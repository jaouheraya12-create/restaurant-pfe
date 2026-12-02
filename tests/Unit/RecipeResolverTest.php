<?php

namespace App\Tests\Unit;

use App\Entity\Dish;
use App\Entity\Ingredient;
use App\Entity\Menu;
use App\Entity\MenuItem;
use App\Entity\Recipe;
use App\Entity\RecipeLine;
use App\Entity\Unit;
use App\Exception\CircularRecipeException;
use App\Service\RecipeResolver;
use App\Service\UnitConverter;
use PHPUnit\Framework\TestCase;

class RecipeResolverTest extends TestCase
{
    private RecipeResolver $resolver;
    private Unit $g;
    private Unit $kg;

    protected function setUp(): void
    {
        $this->resolver = new RecipeResolver(new UnitConverter());
        $this->g = (new Unit())->setCode('g')->setFamily(Unit::FAMILY_MASS)->setFactorToBase('1.000000')->setIsBase(true);
        $this->kg = (new Unit())->setCode('kg')->setFamily(Unit::FAMILY_MASS)->setFactorToBase('1000.000000');
    }

    public function testResolvesRecursiveSubRecipeAndCalculatesCost(): void
    {
        $tomate = (new Ingredient())->setName('Tomate')->setBaseUnit($this->g)->setCurrentStock('2000.0000')->setAverageCost('0.0100')->setAllergenStatus(Ingredient::ALLERGEN_STATUS_MANUAL);
        $huile = (new Ingredient())->setName('Huile')->setBaseUnit($this->g)->setCurrentStock('1000.0000')->setAverageCost('0.0200')->setAllergenStatus(Ingredient::ALLERGEN_STATUS_MANUAL);

        $sauce = (new Recipe())->setName('Sauce')->setIsSubRecipe(true)->setYieldQuantity('1000.0000')->setYieldUnit($this->g)
            ->addLine((new RecipeLine())->setIngredient($tomate)->setUnit($this->kg)->setQuantity('0.8000'))
            ->addLine((new RecipeLine())->setIngredient($huile)->setUnit($this->g)->setQuantity('200.0000'));

        $poulet = (new Ingredient())->setName('Poulet')->setBaseUnit($this->g)->setCurrentStock('1000.0000')->setAverageCost('0.0600')->setAllergenStatus(Ingredient::ALLERGEN_STATUS_MANUAL);

        $platRecipe = (new Recipe())->setName('Poulet Sauce')->setYieldQuantity('1.0000')
            ->addLine((new RecipeLine())->setIngredient($poulet)->setUnit($this->g)->setQuantity('200.0000'))
            ->addLine((new RecipeLine())->setSubRecipe($sauce)->setUnit($this->g)->setQuantity('250.0000'));

        // 250g / 1000g = 0.25 of sauce -> 200g tomate (2.00) + 50g huile (1.00) + 200g poulet (12.00) = 15.00
        $cost = $this->resolver->calculateRecipeCost($platRecipe, '1.0000');
        $this->assertSame('15.0000', $cost);
    }

    public function testDetectsCircularSubRecipe(): void
    {
        $r1 = (new Recipe())->setName('R1');
        $r2 = (new Recipe())->setName('R2');
        $r1->addLine((new RecipeLine())->setSubRecipe($r2)->setUnit($this->g)->setQuantity('100'));
        $r2->addLine((new RecipeLine())->setSubRecipe($r1)->setUnit($this->g)->setQuantity('100'));

        $this->expectException(CircularRecipeException::class);
        $this->resolver->resolveIngredients($r1);
    }

    public function testDishAndMenuAvailabilityChecksIndirectIngredients(): void
    {
        $farine = (new Ingredient())->setName('Farine')->setBaseUnit($this->g)->setCurrentStock('50.0000')->setAllergens(['gluten'])->setAllergenStatus(Ingredient::ALLERGEN_STATUS_MANUAL);
        $pate = (new Recipe())->setName('Pate')->setIsSubRecipe(true)->setYieldQuantity('100.0000')->setYieldUnit($this->g)
            ->addLine((new RecipeLine())->setIngredient($farine)->setUnit($this->g)->setQuantity('100.0000'));

        $dishRecipe = (new Recipe())->setName('Tarte')->addLine((new RecipeLine())->setSubRecipe($pate)->setUnit($this->g)->setQuantity('100.0000'));
        $dish = (new Dish())->setName('Tarte')->setSellingPrice('8.00')->setRecipe($dishRecipe);

        // Needs 100g farine, only 50g in stock
        $this->assertFalse($this->resolver->isDishAvailable($dish));

        $menu = (new Menu())->setName('Menu')->setSellingPrice('20.00');
        $menu->addItem((new MenuItem())->setSlotName('Dessert')->addDish($dish));
        $this->assertFalse($this->resolver->isMenuAvailable($menu));

        $farine->setCurrentStock('200.0000');
        $this->assertTrue($this->resolver->isDishAvailable($dish));
        $this->assertTrue($this->resolver->isMenuAvailable($menu));

        $allergens = $this->resolver->getDishAllergens($dish);
        $this->assertSame(['gluten'], $allergens['allergens']);
        $this->assertFalse($allergens['hasUnknown']);
    }
}
