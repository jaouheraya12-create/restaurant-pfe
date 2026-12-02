<?php

namespace App\Controller;

use App\Entity\Dish;
use App\Entity\Ingredient;
use App\Entity\OrderLine;
use App\Entity\StockMovement;
use App\Exception\InsufficientStockException;
use App\Service\RecipeResolver;
use App\Service\ReplenishmentService;
use App\Service\StockService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_GERANT')]
#[Route('/manager')]
class ManagerController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly RecipeResolver $recipeResolver,
        private readonly ReplenishmentService $replenishmentService,
        private readonly StockService $stockService,
    ) {
    }

    #[Route('', name: 'app_manager_dashboard', methods: ['GET'])]
    public function dashboard(): Response
    {
        $dishes = $this->em->getRepository(Dish::class)->findBy(['isActive' => true], ['name' => 'ASC']);
        $dishMargins = [];
        foreach ($dishes as $dish) {
            $cost = $dish->getRecipe() !== null
                ? $this->recipeResolver->calculateRecipeCost($dish->getRecipe(), '1.0000')
                : '0.0000';
            $price = $dish->getSellingPrice();
            $margin = bcsub($price, $cost, 2);
            $marginPct = bccomp($price, '0', 2) > 0
                ? bcmul(bcdiv($margin, $price, 4), '100', 1)
                : '0.0';
            $dishMargins[] = [
                'dish' => $dish,
                'cost' => $cost,
                'margin' => $margin,
                'marginPct' => $marginPct,
            ];
        }

        // Best sellers
        $bestSellers = $this->em->createQueryBuilder()
            ->select('d.name AS dishName, SUM(l.quantity) AS totalQty, SUM(l.quantity * l.unitPrice) AS revenue')
            ->from(OrderLine::class, 'l')
            ->join('l.dish', 'd')
            ->where('l.status != :cancelled')
            ->setParameter('cancelled', OrderLine::STATUS_CANCELLED)
            ->groupBy('d.id')
            ->orderBy('totalQty', 'DESC')
            ->setMaxResults(8)
            ->getQuery()
            ->getResult();

        // Stock value & alerts
        $ingredients = $this->em->getRepository(Ingredient::class)->findBy([], ['name' => 'ASC']);
        $totalStockValue = '0.00';
        $lowStockIngredients = [];
        foreach ($ingredients as $ing) {
            $val = bcmul($ing->getCurrentStock(), $ing->getAverageCost(), 4);
            $totalStockValue = bcadd($totalStockValue, $val, 2);
            if ($ing->isLowStock()) {
                $lowStockIngredients[] = $ing;
            }
        }

        $suggestions = $this->replenishmentService->getSuggestions(14);

        return $this->render('manager/dashboard.html.twig', [
            'dishMargins' => $dishMargins,
            'bestSellers' => $bestSellers,
            'totalStockValue' => $totalStockValue,
            'lowStockIngredients' => $lowStockIngredients,
            'suggestions' => $suggestions,
            'ingredients' => $ingredients,
        ]);
    }

    #[Route('/loss', name: 'app_manager_record_loss', methods: ['POST'])]
    public function recordLoss(Request $request): Response
    {
        $ingId = $request->request->getInt('ingredientId');
        $qty = (string) $request->request->get('quantity', '0');
        $reason = (string) $request->request->get('reason', StockMovement::REASON_BREAKAGE);
        $notes = trim((string) $request->request->get('notes', ''));

        $ing = $this->em->find(Ingredient::class, $ingId);
        if ($ing === null || $ing->getBaseUnit() === null) {
            $this->addFlash('error', 'Ingrédient invalide.');

            return $this->redirectToRoute('app_manager_dashboard');
        }

        try {
            $this->stockService->recordLoss($ing, $qty, $ing->getBaseUnit(), $reason, $notes ?: null);
            $this->em->flush();
            $this->addFlash('success', sprintf('Perte enregistrée pour %s.', $ing->getName()));
        } catch (\Throwable $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_manager_dashboard');
    }
}
