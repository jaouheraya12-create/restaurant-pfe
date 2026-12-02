<?php

namespace App\Controller;

use App\Entity\OrderLine;
use App\Exception\InsufficientStockException;
use App\Service\OrderService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_CUISINE')]
#[Route('/kitchen')]
class KitchenController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly OrderService $orderService,
    ) {
    }

    #[Route('', name: 'app_kitchen', methods: ['GET'])]
    public function index(): Response
    {
        $lines = $this->em->createQueryBuilder()
            ->select('l', 'o', 'd')
            ->from(OrderLine::class, 'l')
            ->join('l.order', 'o')
            ->join('l.dish', 'd')
            ->where('l.status IN (:statuses)')
            ->setParameter('statuses', [
                OrderLine::STATUS_PENDING,
                OrderLine::STATUS_PREPARING,
                OrderLine::STATUS_READY,
            ])
            ->orderBy('l.createdAt', 'ASC')
            ->getQuery()
            ->getResult();

        return $this->render('kitchen/index.html.twig', [
            'lines' => $lines,
        ]);
    }

    #[Route('/line/{id}/status/{status}', name: 'app_kitchen_line_status', methods: ['POST'])]
    public function updateStatus(OrderLine $line, string $status): Response
    {
        $allowed = [
            OrderLine::STATUS_PREPARING,
            OrderLine::STATUS_READY,
            OrderLine::STATUS_SERVED,
            OrderLine::STATUS_CANCELLED,
        ];
        if (!in_array($status, $allowed, true)) {
            $this->addFlash('error', 'Statut invalide.');

            return $this->redirectToRoute('app_kitchen');
        }

        try {
            $this->orderService->transitionLineStatus($line, $status);
            $this->addFlash('success', sprintf('Plat "%s" → %s', $line->getDish()?->getName() ?? '', $status));
        } catch (InsufficientStockException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_kitchen');
    }
}
