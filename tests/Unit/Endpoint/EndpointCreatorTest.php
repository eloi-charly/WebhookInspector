<?php

namespace App\Tests\Unit\Endpoint;

use App\Entity\Endpoint;
use App\Enum\EndpointLifetimeEnum;
use App\Enum\EndpointStatusEnum;
use App\Repository\EndpointRepository;
use App\Service\Endpoint\EndpointCreator;
use PHPUnit\Framework\TestCase;

final class EndpointCreatorTest extends TestCase
{
    public function testItInitializesAndPersistsTheEndpoint(): void
    {
        $now = new \DateTimeImmutable('2026-12-11 10:00:00');
        $endpoint = (new Endpoint())->setName('Shopify commandes');

        $repository = $this->getMockBuilder(EndpointRepository::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['save'])
            ->getMock();
        $repository->expects(self::once())
            ->method('save')
            ->with($endpoint, true);

        (new EndpointCreator($repository))->create($endpoint, EndpointLifetimeEnum::ONE_HOUR, $now);

        self::assertSame($now, $endpoint->getCreatedAt());
        self::assertEquals(new \DateTimeImmutable('2026-12-11 11:00:00'), $endpoint->getExpiresAt());
        self::assertSame(EndpointStatusEnum::ACTIVE, $endpoint->getStatus());
    }

    public function testAnInfiniteLifetimeNeverExpires(): void
    {
        $now = new \DateTimeImmutable('2026-12-11 10:00:00');
        $endpoint = new Endpoint();

        $repository = self::createStub(EndpointRepository::class);

        (new EndpointCreator($repository))->create($endpoint, EndpointLifetimeEnum::INFINITE, $now);

        self::assertNull($endpoint->getExpiresAt());
        self::assertSame(EndpointStatusEnum::ACTIVE, $endpoint->getStatus());
    }
}
