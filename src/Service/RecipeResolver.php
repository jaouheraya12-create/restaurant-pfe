<?php

namespace App\Service;

use App\Entity\Dish;
use App\Entity\Ingredient;
use App\Entity\Menu;
use App\Entity\Recipe;
use App\Exception\CircularRecipeException;

class RecipeResolver
{
    public function __construct(
        private readonly UnitConverter $unitConverter,
    ) {
    }

    /**
     * Resolves a recipe recursively into flat ingredient requirements in each ingredient's base unit.
     *
     * @return array<int, array{ingredient: Ingredient, quantity: string}>
     */
    public function resolveIngredients(Recipe $recipe, string $portions = '1.0000'): array
    {
        $requirements = [];
        $this->resolveRecursive($recipe, $portions, [], $requirements);

        return $requirements;
    }

    /**
     * @param array<int, bool> $visited
     * @param array<int, array{ingredient: Ingredient, quantity: string}> $requirements
     */
    private function resolveRecursive(Recipe $recipe, string $multiplier, array $visited, array &$requirements): void
    {
        $recipeId = $recipe->getId() ?? spl_object_id($recipe);
        if (isset($visited[$recipeId])) {
            throw new CircularRecipeException(sprintf('Cycle détecté dans la recette "%s".', $recipe->getName()));
        }
        $visited[$recipeId] = true;

        foreach ($recipe->getLines() as $line) {
            if ($line->getIngredient() !== null) {
                $ingredient = $line->getIngredient();
                $baseUnit = $ingredient->getBaseUnit();
                $lineUnit = $line->getUnit();
                if ($baseUnit === null || $lineUnit === null) {
                    continue;
                }

                $qtyInBase = $this->unitConverter->convert($line->getQuantity(), $lineUnit, $baseUnit);
                $scaledQty = bcmul($qtyInBase, $multiplier, 4);

                $ingId = $ingredient->getId() ?? spl_object_id($ingredient);
                if (!isset($requirements[$ingId])) {
                    $requirements[$ingId] = [
                        'ingredient' => $ingredient,
                        'quantity' => '0.0000',
                    ];
                }
                $requirements[$ingId]['quantity'] = bcadd($requirements[$ingId]['quantity'], $scaledQty, 4);
            } elseif ($line->getSubRecipe() !== null) {
                $sub = $line->getSubRecipe();
                $neededQty = $line->getQuantity();
                if ($sub->getYieldUnit() !== null && $line->getUnit() !== null) {
                    $neededQty = $this->unitConverter->convert($neededQty, $line->getUnit(), $sub->getYieldUnit());
                }

                $yield = bccomp($sub->getYieldQuantity(), '0', 4) > 0 ? $sub->getYieldQuantity() : '1.0000';
                $subMultiplier = bcmul(bcdiv($neededQty, $yield, 6), $multiplier, 6);

                $this->resolveRecursive($sub, $subMultiplier, $visited, $requirements);
            }
        }
    }

    public function calculateRecipeCost(Recipe $recipe, string $portions = '1.0000'): string
    {
        $requirements = $this->resolveIngredients($recipe, $portions);
        $totalCost = '0.0000';

        foreach ($requirements as $req) {
            $lineCost = bcmul($req['quantity'], $req['ingredient']->getAverageCost(), 4);
            $totalCost = bcadd($totalCost, $lineCost, 4);
        }

        return $totalCost;
    }

    public function isDishAvailable(Dish $dish, int $portions = 1): bool
    {
        if (!$dish->isActive() || $dish->getRecipe() === null) {
            return false;
        }

        $requirements = $this->resolveIngredients($dish->getRecipe(), (string) $portions);
        foreach ($requirements as $req) {
            if (bccomp($req['ingredient']->getCurrentStock(), $req['quantity'], 4) < 0) {
                return false;
            }
        }

        return true;
    }

    public function isMenuAvailable(Menu $menu): bool
    {
        if (!$menu->isActive() || $menu->getItems()->isEmpty()) {
            return false;
        }

        foreach ($menu->getItems() as $slot) {
            $slotAvailable = false;
            foreach ($slot->getDishes() as $dish) {
                if ($this->isDishAvailable($dish, 1)) {
                    $slotAvailable = true;
                    break;
                }
            }
            if (!$slotAvailable) {
                return false;
            }
        }

        return true;
    }

    /**
     * Aggregates allergens & traces recursively for a dish, tracking unknown statuses.
     *
     * @return array{allergens: list<string>, traces: list<string>, hasUnknown: bool, sources: array<string, list<string>>}
     */
    public function getDishAllergens(Dish $dish): array
    {
        if ($dish->getRecipe() === null) {
            return ['allergens' => [], 'traces' => [], 'hasUnknown' => true, 'sources' => []];
        }

        $requirements = $this->resolveIngredients($dish->getRecipe(), '1.0000');
        $allergens = [];
        $traces = [];
        $hasUnknown = false;
        $sources = [];

        foreach ($requirements as $req) {
            $ing = $req['ingredient'];
            if ($ing->getAllergenStatus() === Ingredient::ALLERGEN_STATUS_UNKNOWN) {
                $hasUnknown = true;
            }
            foreach ($ing->getAllergens() as $a) {
                $allergens[] = $a;
                $sources[$a][] = $ing->getName();
            }
            foreach ($ing->getTraces() as $t) {
                $traces[] = $t;
            }
        }

        $allergens = array_values(array_unique($allergens));
        sort($allergens);
        $traces = array_values(array_unique($traces));
        sort($traces);

        foreach ($sources as $k => $list) {
            $sources[$k] = array_values(array_unique($list));
        }

        return [
            'allergens' => $allergens,
            'traces' => $traces,
            'hasUnknown' => $hasUnknown,
            'sources' => $sources,
        ];
    }
}
