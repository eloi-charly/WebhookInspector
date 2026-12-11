<?php

namespace App\Tests\Unit\Command;

use App\Command\ListEndpointCommand;
use App\Entity\Endpoint;
use App\Repository\EndpointRepository;
use App\Service\Endpoint\EndpointService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Style\SymfonyStyle;

final class ListEndpointCommandTest extends TestCase
{
    public function testItListsEndpointNames(): void
    {
        $command = $this->createCommand([
            (new Endpoint())->setName('Shopify'),
            (new Endpoint())->setName('Stripe'),
        ]);
        $output = new BufferedOutput();

        $exitCode = $command->__invoke(new SymfonyStyle(new ArrayInput([]), $output));

        self::assertSame(Command::SUCCESS, $exitCode);
        self::assertSame("Shopify\nStripe\n", str_replace("\r\n", "\n", $output->fetch()));
    }

    public function testItReportsWhenNoEndpointExists(): void
    {
        $command = $this->createCommand([]);
        $output = new BufferedOutput();

        $exitCode = $command->__invoke(new SymfonyStyle(new ArrayInput([]), $output));

        self::assertSame(Command::SUCCESS, $exitCode);
        self::assertSame("No endpoints found.\n", str_replace("\r\n", "\n", $output->fetch()));
    }

    /**
     * @param list<Endpoint> $endpoints
     */
    private function createCommand(array $endpoints): ListEndpointCommand
    {
        $repository = self::createStub(EndpointRepository::class);
        $repository->method('findBy')->willReturn($endpoints);

        return new ListEndpointCommand(new EndpointService($repository));
    }
}
