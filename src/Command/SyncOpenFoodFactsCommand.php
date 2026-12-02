<?php

namespace App\Command;

use App\Entity\Ingredient;
use App\Service\OpenFoodFactsClient;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:off:sync',
    description: 'Synchronise les fiches produits et allergènes des ingrédients ayant un code-barres via Open Food Facts.',
)]
class SyncOpenFoodFactsCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly OpenFoodFactsClient $offClient,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $ingredients = $this->em->createQueryBuilder()
            ->select('i')
            ->from(Ingredient::class, 'i')
            ->where('i.barcode IS NOT NULL')
            ->getQuery()
            ->getResult();

        $synced = 0;
        $skipped = 0;

        foreach ($ingredients as $ing) {
            if ($this->offClient->syncIngredient($ing)) {
                $synced++;
                $io->text(sprintf('Synchronisé : %s (%s)', $ing->getName(), $ing->getBarcode()));
            } else {
                $skipped++;
                $io->text(sprintf('Ignoré / inconnu : %s (%s)', $ing->getName(), $ing->getAllergenStatus()));
            }
        }

        $this->em->flush();
        $io->success(sprintf('Terminé : %d synchronisé(s), %d ignoré(s).', $synced, $skipped));

        return Command::SUCCESS;
    }
}
