<?php

namespace App\Service;

use App\Entity\Ingredient;
use App\Entity\Inventory;
use App\Entity\OrderLine;
use App\Entity\PurchaseOrder;
use App\Entity\StockMovement;
use App\Entity\Unit;
use App\Exception\InsufficientStockException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

class StockService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly RecipeResolver $recipeResolver,
        private readonly UnitConverter $unitConverter,
    ) {
    }

    /**
     * Deducts stock for an OrderLine in a single transaction with PESSIMISTIC_WRITE locks.
     */
    public function deductForOrderLine(OrderLine $line): void
    {
        if ($line->isStockDeducted()) {
            return;
        }

        $dish = $line->getDish();
        if ($dish === null || $dish->getRecipe() === null) {
            throw new \InvalidArgumentException('La ligne de commande doit référencer un plat avec une recette.');
        }

        $requirements = $this->recipeResolver->resolveIngredients($dish->getRecipe(), (string) $line->getQuantity());
        if ($requirements === []) {
            $line->setStockDeducted(true);

            return;
        }

        // Deterministic sort by ingredient ID to prevent deadlocks
        ksort($requirements);

        $this->em->wrapInTransaction(function () use ($line, $requirements): void {
            /** @var array<int, array{ingredient: Ingredient, quantity: string}> $locked */
            $locked = [];

            foreach ($requirements as $ingId => $req) {
                $ingredient = $this->em->find(Ingredient::class, $ingId, LockMode::PESSIMISTIC_WRITE);
                if ($ingredient === null) {
                    throw new \RuntimeException(sprintf('Ingrédient #%d introuvable.', $ingId));
                }

                if (bccomp($ingredient->getCurrentStock(), $req['quantity'], 4) < 0) {
                    throw new InsufficientStockException(sprintf(
                        'Stock insuffisant pour "%s" (disponible : %s, requis : %s).',
                        $ingredient->getName(),
                        $ingredient->getCurrentStock(),
                        $req['quantity'],
                    ));
                }

                $locked[$ingId] = ['ingredient' => $ingredient, 'quantity' => $req['quantity']];
            }

            foreach ($locked as $item) {
                $ingredient = $item['ingredient'];
                $qty = $item['quantity'];

                $newStock = bcsub($ingredient->getCurrentStock(), $qty, 4);
                $ingredient->setCurrentStock($newStock);

                $movement = (new StockMovement())
                    ->setIngredient($ingredient)
                    ->setType(StockMovement::TYPE_CONSUMPTION)
                    ->setQuantity(bcmul($qty, '-1', 4))
                    ->setUnitCost($ingredient->getAverageCost())
                    ->setReferenceType('OrderLine')
                    ->setReferenceId($line->getId())
                    ->setNotes(sprintf('Consommation plat "%s" x%d', $line->getDish()?->getName() ?? '', $line->getQuantity()));

                $this->em->persist($movement);
            }

            $line->setStockDeducted(true);
        });
    }

    /**
     * Cancels an order line: restores stock if not yet served, or records a loss if already served.
     */
    public function cancelOrderLine(OrderLine $line): void
    {
        if ($line->getStatus() === OrderLine::STATUS_CANCELLED) {
            return;
        }

        $wasServed = $line->getStatus() === OrderLine::STATUS_SERVED;

        if (!$line->isStockDeducted()) {
            $line->setStatus(OrderLine::STATUS_CANCELLED);

            return;
        }

        $dish = $line->getDish();
        $requirements = ($dish !== null && $dish->getRecipe() !== null)
            ? $this->recipeResolver->resolveIngredients($dish->getRecipe(), (string) $line->getQuantity())
            : [];
        ksort($requirements);

        $this->em->wrapInTransaction(function () use ($line, $requirements, $wasServed): void {
            foreach ($requirements as $ingId => $req) {
                $ingredient = $this->em->find(Ingredient::class, $ingId, LockMode::PESSIMISTIC_WRITE);
                if ($ingredient === null) {
                    continue;
                }

                if ($wasServed) {
                    // Already served: stock is not restored; log a loss movement for traceability
                    $movement = (new StockMovement())
                        ->setIngredient($ingredient)
                        ->setType(StockMovement::TYPE_LOSS)
                        ->setQuantity('0.0000')
                        ->setUnitCost($ingredient->getAverageCost())
                        ->setWasteReason(StockMovement::REASON_KITCHEN_ERROR)
                        ->setReferenceType('OrderLine')
                        ->setReferenceId($line->getId())
                        ->setNotes(sprintf('Annulation après service (%s, qté %s)', $line->getDish()?->getName() ?? '', $req['quantity']));
                    $this->em->persist($movement);
                } else {
                    // Not yet served: restore stock
                    $ingredient->setCurrentStock(bcadd($ingredient->getCurrentStock(), $req['quantity'], 4));
                    $movement = (new StockMovement())
                        ->setIngredient($ingredient)
                        ->setType(StockMovement::TYPE_CORRECTION)
                        ->setQuantity($req['quantity'])
                        ->setUnitCost($ingredient->getAverageCost())
                        ->setReferenceType('OrderLine')
                        ->setReferenceId($line->getId())
                        ->setNotes(sprintf('Remise en stock suite annulation "%s"', $line->getDish()?->getName() ?? ''));
                    $this->em->persist($movement);
                }
            }

            if (!$wasServed) {
                $line->setStockDeducted(false);
            }
            $line->setStatus(OrderLine::STATUS_CANCELLED);
        });
    }

    public function recordLoss(Ingredient $ingredient, string $quantityInUnit, Unit $unit, string $reason, ?string $notes = null): StockMovement
    {
        $validReasons = [
            StockMovement::REASON_BREAKAGE,
            StockMovement::REASON_EXPIRY,
            StockMovement::REASON_KITCHEN_ERROR,
        ];
        if (!in_array($reason, $validReasons, true)) {
            throw new \InvalidArgumentException(sprintf('Motif de perte invalide : "%s".', $reason));
        }

        $baseUnit = $ingredient->getBaseUnit();
        if ($baseUnit === null) {
            throw new \LogicException('Ingrédient sans unité de base.');
        }

        $qtyBase = $this->unitConverter->convert($quantityInUnit, $unit, $baseUnit);
        if (bccomp($qtyBase, '0', 4) <= 0) {
            throw new \InvalidArgumentException('La quantité perdue doit être strictement positive.');
        }

        return $this->em->wrapInTransaction(function () use ($ingredient, $qtyBase, $reason, $notes): StockMovement {
            $locked = $this->em->find(Ingredient::class, $ingredient->getId(), LockMode::PESSIMISTIC_WRITE) ?? $ingredient;

            if (bccomp($locked->getCurrentStock(), $qtyBase, 4) < 0) {
                throw new InsufficientStockException(sprintf(
                    'Impossible d\'enregistrer une perte de %s : stock actuel de "%s" est de %s.',
                    $qtyBase,
                    $locked->getName(),
                    $locked->getCurrentStock(),
                ));
            }

            $locked->setCurrentStock(bcsub($locked->getCurrentStock(), $qtyBase, 4));

            $movement = (new StockMovement())
                ->setIngredient($locked)
                ->setType(StockMovement::TYPE_LOSS)
                ->setQuantity(bcmul($qtyBase, '-1', 4))
                ->setUnitCost($locked->getAverageCost())
                ->setWasteReason($reason)
                ->setNotes($notes);

            $this->em->persist($movement);

            return $movement;
        });
    }

    public function receivePurchaseOrder(PurchaseOrder $po): void
    {
        if ($po->getStatus() === PurchaseOrder::STATUS_RECEIVED) {
            throw new \LogicException('Cette commande fournisseur a déjà été réceptionnée.');
        }

        $this->em->wrapInTransaction(function () use ($po): void {
            foreach ($po->getLines() as $line) {
                $ing = $line->getIngredient();
                $unit = $line->getUnit();
                if ($ing === null || $unit === null || $ing->getBaseUnit() === null) {
                    continue;
                }

                $locked = $this->em->find(Ingredient::class, $ing->getId(), LockMode::PESSIMISTIC_WRITE) ?? $ing;

                $receivedBase = $this->unitConverter->convert($line->getQuantity(), $unit, $locked->getBaseUnit());
                $unitPriceBase = $this->unitConverter->pricePerUnitToBase($line->getUnitPrice(), $unit);

                $oldStock = $locked->getCurrentStock();
                $oldAvgCost = $locked->getAverageCost();
                $newStock = bcadd($oldStock, $receivedBase, 4);

                // Weighted Average Cost (CMP)
                if (bccomp($newStock, '0', 4) > 0) {
                    $totalValue = bcadd(
                        bcmul($oldStock, $oldAvgCost, 6),
                        bcmul($receivedBase, $unitPriceBase, 6),
                        6,
                    );
                    $newAvgCost = bcdiv($totalValue, $newStock, 4);
                    $locked->setAverageCost($newAvgCost);
                }

                $locked->setCurrentStock($newStock);

                $movement = (new StockMovement())
                    ->setIngredient($locked)
                    ->setType(StockMovement::TYPE_PURCHASE)
                    ->setQuantity($receivedBase)
                    ->setUnitCost($unitPriceBase)
                    ->setReferenceType('PurchaseOrder')
                    ->setReferenceId($po->getId())
                    ->setNotes(sprintf('Réception %s', $po->getReference()));

                $this->em->persist($movement);
            }

            $po->setStatus(PurchaseOrder::STATUS_RECEIVED);
            $po->setReceivedAt(new \DateTimeImmutable());
        });
    }

    public function validateInventory(Inventory $inventory): void
    {
        if ($inventory->getStatus() === Inventory::STATUS_VALIDATED) {
            throw new \LogicException('Cet inventaire est déjà validé.');
        }

        $this->em->wrapInTransaction(function () use ($inventory): void {
            foreach ($inventory->getLines() as $line) {
                $ing = $line->getIngredient();
                if ($ing === null) {
                    continue;
                }

                $locked = $this->em->find(Ingredient::class, $ing->getId(), LockMode::PESSIMISTIC_WRITE) ?? $ing;
                $counted = $line->getCountedQuantity();
                if (bccomp($counted, '0', 4) < 0) {
                    throw new \InvalidArgumentException('La quantité comptée ne peut pas être négative.');
                }

                $theoretical = $locked->getCurrentStock();
                $line->setTheoreticalQuantity($theoretical);
                $discrepancy = bcsub($counted, $theoretical, 4);
                $line->setDiscrepancy($discrepancy);

                if (bccomp($discrepancy, '0', 4) !== 0) {
                    $locked->setCurrentStock($counted);

                    $movement = (new StockMovement())
                        ->setIngredient($locked)
                        ->setType(StockMovement::TYPE_INVENTORY)
                        ->setQuantity($discrepancy)
                        ->setUnitCost($locked->getAverageCost())
                        ->setReferenceType('Inventory')
                        ->setReferenceId($inventory->getId())
                        ->setNotes(sprintf('Régularisation inventaire %s', $inventory->getReference()));

                    $this->em->persist($movement);
                }
            }

            $inventory->setStatus(Inventory::STATUS_VALIDATED);
            $inventory->setValidatedAt(new \DateTimeImmutable());
        });
    }
}
