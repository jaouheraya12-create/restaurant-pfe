<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'unit')]
class Unit
{
    public const FAMILY_MASS = 'mass';
    public const FAMILY_VOLUME = 'volume';
    public const FAMILY_PIECE = 'piece';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 16, unique: true)]
    private string $code = '';

    #[ORM\Column(length: 64)]
    private string $name = '';

    #[ORM\Column(length: 20)]
    private string $family = self::FAMILY_MASS;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 6)]
    private string $factorToBase = '1.000000';

    #[ORM\Column]
    private bool $isBase = false;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = $code;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getFamily(): string
    {
        return $this->family;
    }

    public function setFamily(string $family): static
    {
        $this->family = $family;

        return $this;
    }

    public function getFactorToBase(): string
    {
        return $this->factorToBase;
    }

    public function setFactorToBase(string $factorToBase): static
    {
        $this->factorToBase = $factorToBase;

        return $this;
    }

    public function isBase(): bool
    {
        return $this->isBase;
    }

    public function setIsBase(bool $isBase): static
    {
        $this->isBase = $isBase;

        return $this;
    }

    public function __toString(): string
    {
        return $this->code ?: $this->name;
    }
}
