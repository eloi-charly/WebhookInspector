<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Endpoint;
use App\Enum\EndpointStatusEnum;
use PHPUnit\Framework\TestCase;

final class EndpointTest extends TestCase
{
    public function testToggleStatusDisablesAnActiveEndpoint(): void
    {
        $endpoint = (new Endpoint())->setStatus(EndpointStatusEnum::ACTIVE);

        $endpoint->toggleStatus();

        self::assertSame(EndpointStatusEnum::DISABLED, $endpoint->getStatus());
    }

    public function testToggleStatusActivatesADisabledEndpoint(): void
    {
        $endpoint = (new Endpoint())->setStatus(EndpointStatusEnum::DISABLED);

        $endpoint->toggleStatus();

        self::assertSame(EndpointStatusEnum::ACTIVE, $endpoint->getStatus());
    }

    public function testToggleStatusLeavesAnExpiredEndpointUnchanged(): void
    {
        $endpoint = (new Endpoint())->setStatus(EndpointStatusEnum::EXPIRED);

        $endpoint->toggleStatus();

        self::assertSame(EndpointStatusEnum::EXPIRED, $endpoint->getStatus());
    }

    public function testToggleStatusLeavesAnEndpointWithoutStatusUnchanged(): void
    {
        $endpoint = new Endpoint();

        $endpoint->toggleStatus();

        self::assertNull($endpoint->getStatus());
    }
}
