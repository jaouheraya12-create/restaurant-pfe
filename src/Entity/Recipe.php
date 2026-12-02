<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'recipe')]
class Recipe
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    private string $name = '';

    #[ORM\Column]
    private bool $isSubRecipe = false;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 4)]
    private string $yieldQuantity = '1.0000';

    #[ORM\ManyToOne(targetEntity: Unit::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?Unit $yieldUnit = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $instructions = null;

    /** @var Collection<int, RecipeLine> */
    #[ORM\OneToMany(targetEntity: RecipeLine::class, mappedBy: 'recipe', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $lines;

    public function __construct()
    {
        $this->lines = new ArrayCollection();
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

    public function isSubRecipe(): bool
    {
        return $this->isSubRecipe;
    }

    public function setIsSubRecipe(bool $isSubRecipe): static
    {
        $this->isSubRecipe = $isSubRecipe;

        return $this;
    }

    public function getYieldQuantity(): string
    {
        return $this->yieldQuantity;
    }

    public function setYieldQuantity(string $yieldQuantity): static
    {
        $this->yieldQuantity = $yieldQuantity;

        return $this;
    }

    public function getYieldUnit(): ?Unit
    {
        return $this->yieldUnit;
    }

    public function setYieldUnit(?Unit $yieldUnit): static
    {
        $this->yieldUnit = $yieldUnit;

        return $this;
    }

    public function getInstructions(): ?string
    {
        return $this->instructions;
    }

    public function setInstructions(?string $instructions): static
    {
        $this->instructions = $instructions;

        return $this;
    }

    /** @return Collection<int, RecipeLine> */
    public function getLines(): Collection
    {
        return $this->lines;
    }

    public function addLine(RecipeLine $line): static
    {
        if (!$this->lines->contains($line)) {
            $this->lines->add($line);
            $line->setRecipe($this);
        }

        return $this;
    }

    public function removeLine(RecipeLine $line): static
    {
        if ($this->lines->removeElement($line) && $line->getRecipe() === $this) {
            $line->setRecipe(null);
        }

        return $this;
    }

    public function __toString(): string
    {
        return $this->name;
    }
}
