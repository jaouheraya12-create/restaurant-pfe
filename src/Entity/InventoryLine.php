<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'inventory_line')]
class InventoryLine
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Inventory::class, inversedBy: 'lines')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Inventory $inventory = null;

    #[ORM\ManyToOne(targetEntity: Ingredient::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Ingredient $ingredient = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 4)]
    private string $theoreticalQuantity = '0.0000';

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 4)]
    private string $countedQuantity = '0.0000';

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 4)]
    private string $discrepancy = '0.0000';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getInventory(): ?Inventory
    {
        return $this->inventory;
    }

    public function setInventory(?Inventory $inventory): static
    {
        $this->inventory = $inventory;

        return $this;
    }

    public function getIngredient(): ?Ingredient
    {
        return $this->ingredient;
    }

    public function setIngredient(?Ingredient $ingredient): static
    {
        $this->ingredient = $ingredient;

        return $this;
    }

    public function getTheoreticalQuantity(): string
    {
        return $this->theoreticalQuantity;
    }

    public function setTheoreticalQuantity(string $theoreticalQuantity): static
    {
        $this->theoreticalQuantity = $theoreticalQuantity;

        return $this;
    }

    public function getCountedQuantity(): string
    {
        return $this->countedQuantity;
    }

    public function setCountedQuantity(string $countedQuantity): static
    {
        $this->countedQuantity = $countedQuantity;

        return $this;
    }

    public function getDiscrepancy(): string
    {
        return $this->discrepancy;
    }

    public function setDiscrepancy(string $discrepancy): static
    {
        $this->discrepancy = $discrepancy;

        return $this;
    }
}
