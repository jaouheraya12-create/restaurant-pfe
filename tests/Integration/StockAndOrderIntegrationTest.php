<?php

namespace App\Tests\Integration;

use App\Entity\Dish;
use App\Entity\Ingredient;
use App\Entity\Inventory;
use App\Entity\InventoryLine;
use App\Entity\OrderLine;
use App\Entity\PurchaseOrder;
use App\Entity\PurchaseOrderLine;
use App\Entity\Recipe;
use App\Entity\RecipeLine;
use App\Entity\StockMovement;
use App\Entity\Supplier;
use App\Entity\Unit;
use App\Exception\InsufficientStockException;
use App\Service\OrderService;
use App\Service\StockService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class StockAndOrderIntegrationTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private StockService $stockService;
    private OrderService $orderService;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        $this->em = $container->get(EntityManagerInterface::class);
        $this->stockService = $container->get(StockService::class);
        $this->orderService = $container->get(OrderService::class);

        $this->em->beginTransaction();
    }

    protected function tearDown(): void
    {
        if ($this->em->getConnection()->isTransactionActive()) {
            $this->em->rollback();
        }
        parent::tearDown();
    }

    public function testOrderLineLifecycleDeductsStockSnapshotsCostAndHandlesCancellation(): void
    {
        $g = (new Unit())->setCode('test_g')->setName('Test g')->setFamily(Unit::FAMILY_MASS)->setFactorToBase('1.000000')->setIsBase(true);
        $this->em->persist($g);

        $ing = (new Ingredient())->setName('Test Poulet')->setBaseUnit($g)->setCurrentStock('500.0000')->setAlertThreshold('100.0000')->setAverageCost('0.0500');
        $this->em->persist($ing);

        $recipe = (new Recipe())->setName('Test Recette');
        $recipe->addLine((new RecipeLine())->setIngredient($ing)->setUnit($g)->setQuantity('200.0000'));
        $this->em->persist($recipe);

        $dish = (new Dish())->setName('Test Plat')->setSellingPrice('15.00')->setRecipe($recipe);
        $this->em->persist($dish);
        $this->em->flush();

        $order = $this->orderService->createOrder('T99');
        $line = $this->orderService->addDishLine($order, $dish, 2);
        $this->em->flush();

        // Snapshot cost = 200 * 0.05 = 10.0000
        $this->assertSame('10.0000', $line->getUnitCost());
        $this->assertSame('15.00', $line->getUnitPrice());

        // Transition to preparing deducts 400g
        $this->orderService->transitionLineStatus($line, OrderLine::STATUS_PREPARING);
        $this->em->refresh($ing);
        $this->assertSame('100.0000', $ing->getCurrentStock());

        // Cancel before served restores 400g
        $this->orderService->transitionLineStatus($line, OrderLine::STATUS_CANCELLED);
        $this->em->refresh($ing);
        $this->assertSame('500.0000', $ing->getCurrentStock());
    }

    public function testInsufficientStockRollsBackAndNeverGoesNegative(): void
    {
        $g = (new Unit())->setCode('test_g2')->setName('Test g2')->setFamily(Unit::FAMILY_MASS)->setFactorToBase('1.000000')->setIsBase(true);
        $this->em->persist($g);

        $ing = (new Ingredient())->setName('Test Safran')->setBaseUnit($g)->setCurrentStock('5.0000')->setAverageCost('4.0000');
        $this->em->persist($ing);

        $recipe = (new Recipe())->setName('Test Recette Safran');
        $recipe->addLine((new RecipeLine())->setIngredient($ing)->setUnit($g)->setQuantity('10.0000'));
        $this->em->persist($recipe);

        $dish = (new Dish())->setName('Plat Safran')->setSellingPrice('30.00')->setRecipe($recipe);
        $this->em->persist($dish);
        $this->em->flush();

        $order = $this->orderService->createOrder('T98');
        $line = (new OrderLine())->setOrder($order)->setDish($dish)->setQuantity(1)->setUnitPrice('30.00')->setUnitCost('40.0000');
        $order->addLine($line);
        $this->em->persist($line);
        $this->em->flush();

        $this->expectException(InsufficientStockException::class);
        $this->stockService->deductForOrderLine($line);
    }

    public function testPurchaseReceptionUpdatesWeightedAverageCostAndInventoryValidatesDiscrepancy(): void
    {
        $g = (new Unit())->setCode('test_g3')->setName('Test g3')->setFamily(Unit::FAMILY_MASS)->setFactorToBase('1.000000')->setIsBase(true);
        $this->em->persist($g);

        $supplier = (new Supplier())->setName('Test Fournisseur');
        $this->em->persist($supplier);

        $ing = (new Ingredient())->setName('Test Tomate')->setBaseUnit($g)->setCurrentStock('100.0000')->setAverageCost('1.0000');
        $this->em->persist($ing);

        $po = (new PurchaseOrder())->setReference('PO-TEST-1')->setSupplier($supplier);
        $po->addLine((new PurchaseOrderLine())->setIngredient($ing)->setUnit($g)->setQuantity('100.0000')->setUnitPrice('3.0000'));
        $this->em->persist($po);
        $this->em->flush();

        $this->stockService->receivePurchaseOrder($po);
        $this->em->refresh($ing);

        // (100*1 + 100*3) / 200 = 2.0000
        $this->assertSame('200.0000', $ing->getCurrentStock());
        $this->assertSame('2.0000', $ing->getAverageCost());

        // Loss recording
        $loss = $this->stockService->recordLoss($ing, '20.0000', $g, StockMovement::REASON_BREAKAGE, 'Casse test');
        $this->em->flush();
        $this->assertSame(StockMovement::TYPE_LOSS, $loss->getType());
        $this->assertSame('180.0000', $ing->getCurrentStock());

        // Physical inventory
        $inv = (new Inventory())->setReference('INV-TEST-1');
        $invLine = (new InventoryLine())->setIngredient($ing)->setCountedQuantity('175.0000');
        $inv->addLine($invLine);
        $this->em->persist($inv);
        $this->em->flush();

        $this->stockService->validateInventory($inv);
        $this->em->refresh($ing);
        $this->assertSame('175.0000', $ing->getCurrentStock());
        $this->assertSame('-5.0000', $invLine->getDiscrepancy());
    }
}
