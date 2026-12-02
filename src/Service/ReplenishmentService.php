<?php

namespace App\Service;

use App\Entity\Ingredient;
use App\Entity\StockMovement;
use Doctrine\ORM\EntityManagerInterface;

class ReplenishmentService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {
    }

    /**
     * Computes replenishment suggestions based on moving average consumption over the last $days days.
     *
     * @return list<array{
     *     ingredient: Ingredient,
     *     avgDailyConsumption: string,
     *     leadTimeDays: int,
     *     suggestedQuantity: string,
     *     daysRemaining: ?string,
     *     isUrgent: bool
     * }>
     */
    public function getSuggestions(int $days = 14): array
    {
        $since = new \DateTimeImmutable(sprintf('-%d days', $days));

        $rows = $this->em->createQueryBuilder()
            ->select('IDENTITY(m.ingredient) AS ingId, SUM(ABS(m.quantity)) AS totalConsumed')
            ->from(StockMovement::class, 'm')
            ->where('m.type = :type')
            ->andWhere('m.createdAt >= :since')
            ->setParameter('type', StockMovement::TYPE_CONSUMPTION)
            ->setParameter('since', $since)
            ->groupBy('m.ingredient')
            ->getQuery()
            ->getResult();

        /** @var array<int, string> $consumptionByIng */
        $consumptionByIng = [];
        foreach ($rows as $row) {
            $consumptionByIng[(int) $row['ingId']] = (string) $row['totalConsumed'];
        }

        $ingredients = $this->em->getRepository(Ingredient::class)->findBy([], ['name' => 'ASC']);

        return $this->computeFromConsumptionMap($ingredients, $consumptionByIng, $days);
    }

    /**
     * Pure calculation helper (easy to unit-test without DB).
     *
     * @param list<Ingredient> $ingredients
     * @param array<int, string> $consumptionByIngId
     * @return list<array{
     *     ingredient: Ingredient,
     *     avgDailyConsumption: string,
     *     leadTimeDays: int,
     *     suggestedQuantity: string,
     *     daysRemaining: ?string,
     *     isUrgent: bool
     * }>
     */
    public function computeFromConsumptionMap(array $ingredients, array $consumptionByIngId, int $days = 14): array
    {
        $suggestions = [];
        $daysStr = (string) max(1, $days);

        foreach ($ingredients as $ing) {
            $id = $ing->getId() ?? 0;
            $totalConsumed = $consumptionByIngId[$id] ?? '0.0000';
            $avgDaily = bcdiv($totalConsumed, $daysStr, 4);
            $lead = max(1, $ing->getSupplierLeadTimeDays());

            // Target = (avgDaily * leadTime) + alertThreshold
            $target = bcadd(bcmul($avgDaily, (string) $lead, 4), $ing->getAlertThreshold(), 4);
            $needed = bcsub($target, $ing->getCurrentStock(), 4);

            $suggested = bccomp($needed, '0', 4) > 0 ? $needed : '0.0000';
            $daysRemaining = bccomp($avgDaily, '0', 4) > 0
                ? bcdiv($ing->getCurrentStock(), $avgDaily, 1)
                : null;

            $isUrgent = $ing->isLowStock() || bccomp($suggested, '0', 4) > 0;
            if ($isUrgent) {
                $suggestions[] = [
                    'ingredient' => $ing,
                    'avgDailyConsumption' => $avgDaily,
                    'leadTimeDays' => $lead,
                    'suggestedQuantity' => $suggested,
                    'daysRemaining' => $daysRemaining,
                    'isUrgent' => $ing->isLowStock(),
                ];
            }
        }

        return $suggestions;
    }
}
