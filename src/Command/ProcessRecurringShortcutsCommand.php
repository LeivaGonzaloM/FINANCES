<?php

namespace App\Command;

use App\Repository\UserRepository;
use App\Service\RecurringShortcutService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:recurrentes:procesar',
    description: 'Procesa suscripciones vencidas y avisos previos para todos los usuarios activos.',
)]
final class ProcessRecurringShortcutsCommand extends Command
{
    public function __construct(
        private readonly RecurringShortcutService $recurrentes,
        private readonly UserRepository $users,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $usuarios = $this->users->findActivos();
        foreach ($usuarios as $usuario) {
            $this->recurrentes->sync($usuario);
        }

        $io = new SymfonyStyle($input, $output);
        $io->success(\sprintf('Suscripciones procesadas para %d usuario(s).', \count($usuarios)));

        return Command::SUCCESS;
    }
}
