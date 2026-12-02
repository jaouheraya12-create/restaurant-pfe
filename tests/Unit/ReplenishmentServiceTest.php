<?php

namespace App\Tests\Unit;

use App\Entity\Ingredient;
use App\Entity\Unit;
use App\Service\ReplenishmentService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

class ReplenishmentServiceTest extends TestCase
{
    public function testComputesSuggestedOrderQuantityFromMovingAverage(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $service = new ReplenishmentService($em);

        $g = (new Unit())->setCode('g')->setFamily(Unit::FAMILY_MASS)->setFactorToBase('1.000000')->setIsBase(true);
        $ing = (new Ingredient())
            ->setName('Poulet')
            ->setBaseUnit($g)
            ->setCurrentStock('1000.0000')
            ->setAlertThreshold('500.0000')
            ->setSupplierLeadTimeDays(3);

        // Reflection to set ID=1
        $ref = new \ReflectionProperty(Ingredient::class, 'id');
        $ref->setValue($ing, 1);

        // 1400g consumed in 14 days => 100g/day * 3 days lead = 300 + 500 threshold = 800 target < 1000 stock => 0 suggested
        $result = $service->computeFromConsumptionMap([$ing], [1 => '1400.0000'], 14);
        $this->assertSame([], $result);

        // 7000g consumed in 14 days => 500g/day * 3 days lead = 1500 + 500 threshold = 2000 target - 1000 stock => 1000 suggested
        $result2 = $service->computeFromConsumptionMap([$ing], [1 => '7000.0000'], 14);
        $this->assertCount(1, $result2);
        $this->assertSame('500.0000', $result2[0]['avgDailyConsumption']);
        $this->assertSame('1000.0000', $result2[0]['suggestedQuantity']);
        $this->assertSame('2.0', $result2[0]['daysRemaining']);
    }
}
