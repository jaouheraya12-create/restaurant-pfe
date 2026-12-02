<?php

namespace App\Controller\Admin;

use App\Entity\Dish;
use App\Entity\Ingredient;
use App\Entity\Inventory;
use App\Entity\Menu;
use App\Entity\Order;
use App\Entity\PurchaseOrder;
use App\Entity\Recipe;
use App\Entity\StockMovement;
use App\Entity\Supplier;
use App\Entity\Unit;
use App\Entity\User;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem as EasyMenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_GERANT')]
class DashboardController extends AbstractDashboardController
{
    #[Route('/admin', name: 'admin')]
    public function index(): Response
    {
        $adminUrlGenerator = $this->container->get(AdminUrlGenerator::class);

        return $this->redirect($adminUrlGenerator->setController(DishCrudController::class)->generateUrl());
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('Restaurant PFE — Back-Office');
    }

    public function configureMenuItems(): iterable
    {
        yield EasyMenuItem::linkToRoute('Tableau de bord Gérant', 'fa fa-chart-line', 'app_manager_dashboard');
        yield EasyMenuItem::section('Carte & Recettes');
        yield EasyMenuItem::linkToCrud('Plats', 'fa fa-utensils', Dish::class);
        yield EasyMenuItem::linkToCrud('Menus composés', 'fa fa-book-open', Menu::class);
        yield EasyMenuItem::linkToCrud('Recettes & Préparations', 'fa fa-list-ol', Recipe::class);

        yield EasyMenuItem::section('Stocks & Achats');
        yield EasyMenuItem::linkToCrud('Ingrédients', 'fa fa-carrot', Ingredient::class);
        yield EasyMenuItem::linkToCrud('Unités', 'fa fa-balance-scale', Unit::class);
        yield EasyMenuItem::linkToCrud('Fournisseurs', 'fa fa-truck', Supplier::class);
        yield EasyMenuItem::linkToCrud('Commandes fournisseurs', 'fa fa-file-invoice', PurchaseOrder::class);
        yield EasyMenuItem::linkToCrud('Mouvements de stock', 'fa fa-exchange-alt', StockMovement::class);
        yield EasyMenuItem::linkToCrud('Inventaires', 'fa fa-clipboard-check', Inventory::class);

        yield EasyMenuItem::section('Salle & Utilisateurs');
        yield EasyMenuItem::linkToCrud('Commandes clients', 'fa fa-receipt', Order::class);
        yield EasyMenuItem::linkToCrud('Utilisateurs', 'fa fa-users', User::class);
    }
}
