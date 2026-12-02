<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'stock_movement')]
#[ORM\Index(columns: ['type', 'created_at'], name: 'idx_stock_movement_type_date')]
class StockMovement
{
    public const TYPE_PURCHASE = 'purchase';
    public const TYPE_CONSUMPTION = 'consumption';
    public const TYPE_LOSS = 'loss';
    public const TYPE_INVENTORY = 'inventory';
    public const TYPE_CORRECTION = 'correction';

    public const REASON_BREAKAGE = 'breakage';
    public const REASON_EXPIRY = 'expiry';
    public const REASON_KITCHEN_ERROR = 'kitchen_error';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Ingredient::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Ingredient $ingredient = null;

    #[ORM\Column(length: 20)]
    private string $type = self::TYPE_CORRECTION;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 4)]
    private string $quantity = '0.0000';

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 4)]
    private string $unitCost = '0.0000';

    #[ORM\Column(length: 32, nullable: true)]
    private ?string $wasteReason = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $referenceType = null;

    #[ORM\Column(nullable: true)]
    private ?int $referenceId = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $notes = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getQuantity(): string
    {
        return $this->quantity;
    }

    public function setQuantity(string $quantity): static
    {
        $this->quantity = $quantity;

        return $this;
    }

    public function getUnitCost(): string
    {
        return $this->unitCost;
    }

    public function setUnitCost(string $unitCost): static
    {
        $this->unitCost = $unitCost;

        return $this;
    }

    public function getWasteReason(): ?string
    {
        return $this->wasteReason;
    }

    public function setWasteReason(?string $wasteReason): static
    {
        $this->wasteReason = $wasteReason;

        return $this;
    }

    public function getReferenceType(): ?string
    {
        return $this->referenceType;
    }

    public function setReferenceType(?string $referenceType): static
    {
        $this->referenceType = $referenceType;

        return $this;
    }

    public function getReferenceId(): ?int
    {
        return $this->referenceId;
    }

    public function setReferenceId(?int $referenceId): static
    {
        $this->referenceId = $referenceId;

        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): static
    {
        $this->notes = $notes;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }
}
