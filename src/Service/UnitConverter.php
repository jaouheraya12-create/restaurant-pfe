<?php

namespace App\Service;

use App\Entity\Unit;
use App\Exception\IncompatibleUnitException;

class UnitConverter
{
    public function toBase(string $quantity, Unit $unit): string
    {
        return bcmul($quantity, $unit->getFactorToBase(), 4);
    }

    public function convert(string $quantity, Unit $from, Unit $to): string
    {
        if ($from->getFamily() !== $to->getFamily()) {
            throw new IncompatibleUnitException(sprintf(
                'Conversion impossible entre "%s" (%s) et "%s" (%s) : familles d\'unités incompatibles.',
                $from->getCode(),
                $from->getFamily(),
                $to->getCode(),
                $to->getFamily(),
            ));
        }

        if ($from->getCode() === $to->getCode()) {
            return bcadd($quantity, '0', 4);
        }

        $inBase = $this->toBase($quantity, $from);

        return bcdiv($inBase, $to->getFactorToBase(), 4);
    }

    /**
     * Converts a unit price expressed per $from unit into a price per 1 base unit.
     */
    public function pricePerUnitToBase(string $unitPrice, Unit $from): string
    {
        return bcdiv($unitPrice, $from->getFactorToBase(), 4);
    }
}
