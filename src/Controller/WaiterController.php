<?php

namespace App\Controller;

use App\Entity\Dish;
use App\Entity\Menu;
use App\Entity\Order;
use App\Entity\OrderLine;
use App\Exception\InsufficientStockException;
use App\Service\OrderService;
use App\Service\RecipeResolver;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_SERVEUR')]
#[Route('/waiter')]
class WaiterController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly RecipeResolver $recipeResolver,
        private readonly OrderService $orderService,
    ) {
    }

    #[Route('', name: 'app_waiter', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $openOrders = $this->em->getRepository(Order::class)->findBy(['status' => Order::STATUS_OPEN], ['id' => 'DESC']);
        $selectedOrderId = $request->query->getInt('orderId');
        $selectedOrder = $selectedOrderId > 0 ? $this->em->find(Order::class, $selectedOrderId) : ($openOrders[0] ?? null);

        $dishes = $this->em->getRepository(Dish::class)->findBy(['isActive' => true], ['category' => 'ASC', 'name' => 'ASC']);
        $dishData = [];
        foreach ($dishes as $dish) {
            $allergenInfo = $this->recipeResolver->getDishAllergens($dish);
            $dishData[] = [
                'dish' => $dish,
                'available' => $this->recipeResolver->isDishAvailable($dish, 1),
                'allergens' => $allergenInfo['allergens'],
                'hasUnknownAllergens' => $allergenInfo['hasUnknown'],
            ];
        }

        $menus = $this->em->getRepository(Menu::class)->findBy(['isActive' => true]);
        $menuData = [];
        foreach ($menus as $menu) {
            $menuData[] = [
                'menu' => $menu,
                'available' => $this->recipeResolver->isMenuAvailable($menu),
            ];
        }

        return $this->render('waiter/index.html.twig', [
            'openOrders' => $openOrders,
            'selectedOrder' => $selectedOrder,
            'dishData' => $dishData,
            'menuData' => $menuData,
        ]);
    }

    #[Route('/order/create', name: 'app_waiter_order_create', methods: ['POST'])]
    public function createOrder(Request $request): Response
    {
        $table = trim((string) $request->request->get('tableNumber', ''));
        if ($table === '') {
            $this->addFlash('error', 'Veuillez saisir un numéro de table.');

            return $this->redirectToRoute('app_waiter');
        }

        $order = $this->orderService->createOrder($table, $this->getUser());
        $this->em->flush();

        $this->addFlash('success', sprintf('Commande ouverte pour la table %s.', $table));

        return $this->redirectToRoute('app_waiter', ['orderId' => $order->getId()]);
    }

    #[Route('/order/{id}/add-dish/{dishId}', name: 'app_waiter_add_dish', methods: ['POST'])]
    public function addDish(Order $order, int $dishId, Request $request): Response
    {
        $dish = $this->em->find(Dish::class, $dishId);
        if ($dish === null) {
            throw $this->createNotFoundException();
        }

        $qty = max(1, $request->request->getInt('quantity', 1));
        try {
            $this->orderService->addDishLine($order, $dish, $qty);
            $this->em->flush();
            $this->addFlash('success', sprintf('%dx "%s" ajouté à la table %s.', $qty, $dish->getName(), $order->getTableNumber()));
        } catch (InsufficientStockException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_waiter', ['orderId' => $order->getId()]);
    }

    #[Route('/order/{id}/close', name: 'app_waiter_close_order', methods: ['POST'])]
    public function closeOrder(Order $order): Response
    {
        $order->setStatus(Order::STATUS_CLOSED);
        $this->em->flush();
        $this->addFlash('success', sprintf('Table %s encaissée et clôturée.', $order->getTableNumber()));

        return $this->redirectToRoute('app_waiter');
    }

    #[Route('/line/{id}/cancel', name: 'app_waiter_cancel_line', methods: ['POST'])]
    public function cancelLine(OrderLine $line): Response
    {
        $orderId = $line->getOrder()?->getId();
        $this->orderService->transitionLineStatus($line, OrderLine::STATUS_CANCELLED);
        $this->addFlash('info', 'Ligne annulée.');

        return $this->redirectToRoute('app_waiter', ['orderId' => $orderId]);
    }
}
