<?php

namespace App\Controller\Admin;

use App\Entity\Ingredient;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class IngredientCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Ingredient::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name', 'Nom');
        yield AssociationField::new('baseUnit', 'Unité de base');
        yield TextField::new('currentStock', 'Stock courant');
        yield TextField::new('alertThreshold', 'Seuil alerte');
        yield TextField::new('averageCost', 'Coût moyen unitaire');
        yield TextField::new('barcode', 'Code-barres')->hideOnIndex();
        yield ChoiceField::new('allergenStatus', 'Statut allergènes')->setChoices([
            'Inconnu / à vérifier' => Ingredient::ALLERGEN_STATUS_UNKNOWN,
            'Synchronisé OFF' => Ingredient::ALLERGEN_STATUS_SYNCED,
            'Saisie manuelle' => Ingredient::ALLERGEN_STATUS_MANUAL,
        ]);
        yield ArrayField::new('allergens', 'Allergènes')->hideOnIndex();
        yield IntegerField::new('supplierLeadTimeDays', 'Délai fournisseur (j)')->hideOnIndex();
    }
}
