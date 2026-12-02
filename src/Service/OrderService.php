<?php

namespace App\Service;

use App\Entity\Dish;
use App\Entity\Menu;
use App\Entity\Order;
use App\Entity\OrderLine;
use App\Entity\User;
use App\Exception\InsufficientStockException;
use Doctrine\ORM\EntityManagerInterface;

class OrderService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly RecipeResolver $recipeResolver,
        private readonly StockService $stockService,
    ) {
    }

    public function createOrder(string $tableNumber, ?User $user = null): Order
    {
        $order = (new Order())
            ->setTableNumber($tableNumber)
            ->setCreatedBy($user)
            ->setStatus(Order::STATUS_OPEN);

        $this->em->persist($order);

        return $order;
    }

    public function addDishLine(Order $order, Dish $dish, int $quantity = 1, ?Menu $menu = null, ?string $overridePrice = null): OrderLine
    {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('La quantité doit être au moins 1.');
        }

        if (!$this->recipeResolver->isDishAvailable($dish, $quantity)) {
            throw new InsufficientStockException(sprintf('Le plat "%s" est indisponible par manque de stock.', $dish->getName()));
        }

        $unitCost = $dish->getRecipe() !== null
            ? $this->recipeResolver->calculateRecipeCost($dish->getRecipe(), '1.0000')
            : '0.0000';

        $line = (new OrderLine())
            ->setOrder($order)
            ->setDish($dish)
            ->setMenu($menu)
            ->setQuantity($quantity)
            ->setUnitPrice($overridePrice ?? $dish->getSellingPrice())
            ->setUnitCost($unitCost)
            ->setStatus(OrderLine::STATUS_PENDING);

        $order->addLine($line);
        $this->em->persist($line);

        return $line;
    }

    public function transitionLineStatus(OrderLine $line, string $newStatus): void
    {
        if ($newStatus === OrderLine::STATUS_CANCELLED) {
            $this->stockService->cancelOrderLine($line);
            $this->em->flush();

            return;
        }

        // Deduct stock when kitchen starts preparing or serves the line
        if (in_array($newStatus, [OrderLine::STATUS_PREPARING, OrderLine::STATUS_READY, OrderLine::STATUS_SERVED], true) && !$line->isStockDeducted()) {
            $this->stockService->deductForOrderLine($line);
        }

        $line->setStatus($newStatus);
        $this->em->flush();
    }
}
