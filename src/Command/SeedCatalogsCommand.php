<?php

namespace App\Command;

use App\Service\CatalogSeeder;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:catalogos:sembrar',
    description: 'Siembra monedas, tipos de billetera y categorías de ejemplo (idempotente).',
)]
final class SeedCatalogsCommand extends Command
{
    public function __construct(private readonly CatalogSeeder $seeder)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->seeder->seed();

        $io = new SymfonyStyle($input, $output);
        $io->success('Catálogos y categorías de ejemplo verificados.');

        return Command::SUCCESS;
    }
}
