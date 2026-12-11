<?php

namespace App\Command;

use App\Service\Endpoint\EndpointService;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'list-endpoint',
    description: 'Lister tous les endpoints',
)]
final class ListEndpointCommand
{
    public function __construct(
        private readonly EndpointService $endpointService,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('Argument optionnel, conservé pour compatibilité (ignoré)')] string $arg = '',
        #[Option('Option conservée pour compatibilité (ignorée)')] bool $enable = false,
    ): int {
        $endpoints = $this->endpointService->getAllEndpoints();

        if (empty($endpoints)) {
            $io->writeln('No endpoints found.');

            return Command::SUCCESS;
        }

        foreach ($endpoints as $endpoint) {
            $io->writeln((string) $endpoint->getName());
        }

        return Command::SUCCESS;
    }
}
