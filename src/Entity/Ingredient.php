<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'ingredient')]
class Ingredient
{
    public const ALLERGEN_STATUS_UNKNOWN = 'unknown';
    public const ALLERGEN_STATUS_SYNCED = 'synced';
    public const ALLERGEN_STATUS_MANUAL = 'manual';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    private string $name = '';

    #[ORM\ManyToOne(targetEntity: Unit::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Unit $baseUnit = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 4)]
    private string $currentStock = '0.0000';

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 4)]
    private string $alertThreshold = '0.0000';

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 4)]
    private string $averageCost = '0.0000';

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $barcode = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $brand = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $offProductName = null;

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $allergens = [];

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $traces = [];

    #[ORM\Column(length: 20)]
    private string $allergenStatus = self::ALLERGEN_STATUS_UNKNOWN;

    #[ORM\Column]
    private int $supplierLeadTimeDays = 2;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $now = new \DateTimeImmutable();
        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getBaseUnit(): ?Unit
    {
        return $this->baseUnit;
    }

    public function setBaseUnit(?Unit $baseUnit): static
    {
        $this->baseUnit = $baseUnit;

        return $this;
    }

    public function getCurrentStock(): string
    {
        return $this->currentStock;
    }

    public function setCurrentStock(string $currentStock): static
    {
        $this->currentStock = $currentStock;
        $this->updatedAt = new \DateTimeImmutable();

        return $this;
    }

    public function getAlertThreshold(): string
    {
        return $this->alertThreshold;
    }

    public function setAlertThreshold(string $alertThreshold): static
    {
        $this->alertThreshold = $alertThreshold;

        return $this;
    }

    public function getAverageCost(): string
    {
        return $this->averageCost;
    }

    public function setAverageCost(string $averageCost): static
    {
        $this->averageCost = $averageCost;

        return $this;
    }

    public function getBarcode(): ?string
    {
        return $this->barcode;
    }

    public function setBarcode(?string $barcode): static
    {
        $this->barcode = $barcode;

        return $this;
    }

    public function getBrand(): ?string
    {
        return $this->brand;
    }

    public function setBrand(?string $brand): static
    {
        $this->brand = $brand;

        return $this;
    }

    public function getOffProductName(): ?string
    {
        return $this->offProductName;
    }

    public function setOffProductName(?string $offProductName): static
    {
        $this->offProductName = $offProductName;

        return $this;
    }

    /** @return list<string> */
    public function getAllergens(): array
    {
        return $this->allergens;
    }

    /** @param list<string> $allergens */
    public function setAllergens(array $allergens): static
    {
        $this->allergens = array_values(array_unique($allergens));

        return $this;
    }

    /** @return list<string> */
    public function getTraces(): array
    {
        return $this->traces;
    }

    /** @param list<string> $traces */
    public function setTraces(array $traces): static
    {
        $this->traces = array_values(array_unique($traces));

        return $this;
    }

    public function getAllergenStatus(): string
    {
        return $this->allergenStatus;
    }

    public function setAllergenStatus(string $allergenStatus): static
    {
        $this->allergenStatus = $allergenStatus;

        return $this;
    }

    public function getSupplierLeadTimeDays(): int
    {
        return $this->supplierLeadTimeDays;
    }

    public function setSupplierLeadTimeDays(int $supplierLeadTimeDays): static
    {
        $this->supplierLeadTimeDays = $supplierLeadTimeDays;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function isLowStock(): bool
    {
        return bccomp($this->currentStock, $this->alertThreshold, 4) <= 0;
    }

    public function __toString(): string
    {
        return $this->name;
    }
}
