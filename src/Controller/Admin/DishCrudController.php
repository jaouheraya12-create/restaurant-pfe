<?php

namespace App\Controller\Admin;

use App\Entity\Dish;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class DishCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Dish::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name', 'Nom du plat');
        yield ChoiceField::new('category', 'Catégorie')->setChoices([
            'Entrée' => Dish::CATEGORY_STARTER,
            'Plat' => Dish::CATEGORY_MAIN,
            'Dessert' => Dish::CATEGORY_DESSERT,
            'Boisson' => Dish::CATEGORY_DRINK,
        ]);
        yield TextField::new('sellingPrice', 'Prix de vente (€)');
        yield AssociationField::new('recipe', 'Recette');
        yield BooleanField::new('isActive', 'Actif');
        yield TextareaField::new('description', 'Description')->hideOnIndex();
    }
}
