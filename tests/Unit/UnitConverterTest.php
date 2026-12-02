<?php

namespace App\Tests\Unit;

use App\Entity\Unit;
use App\Exception\IncompatibleUnitException;
use App\Service\UnitConverter;
use PHPUnit\Framework\TestCase;

class UnitConverterTest extends TestCase
{
    private UnitConverter $converter;
    private Unit $g;
    private Unit $kg;
    private Unit $ml;
    private Unit $l;

    protected function setUp(): void
    {
        $this->converter = new UnitConverter();
        $this->g = (new Unit())->setCode('g')->setName('Gramme')->setFamily(Unit::FAMILY_MASS)->setFactorToBase('1.000000')->setIsBase(true);
        $this->kg = (new Unit())->setCode('kg')->setName('Kilogramme')->setFamily(Unit::FAMILY_MASS)->setFactorToBase('1000.000000');
        $this->ml = (new Unit())->setCode('ml')->setName('Millilitre')->setFamily(Unit::FAMILY_VOLUME)->setFactorToBase('1.000000')->setIsBase(true);
        $this->l = (new Unit())->setCode('l')->setName('Litre')->setFamily(Unit::FAMILY_VOLUME)->setFactorToBase('1000.000000');
    }

    public function testConvertsKilogramsToGrams(): void
    {
        $this->assertSame('2500.0000', $this->converter->convert('2.5', $this->kg, $this->g));
    }

    public function testConvertsMillilitersToLiters(): void
    {
        $this->assertSame('0.7500', $this->converter->convert('750', $this->ml, $this->l));
    }

    public function testConvertsPricePerKilogramToPricePerGram(): void
    {
        $this->assertSame('0.0650', $this->converter->pricePerUnitToBase('65.00', $this->kg));
    }

    public function testThrowsExceptionOnIncompatibleUnitFamilies(): void
    {
        $this->expectException(IncompatibleUnitException::class);
        $this->converter->convert('100', $this->g, $this->ml);
    }
}
