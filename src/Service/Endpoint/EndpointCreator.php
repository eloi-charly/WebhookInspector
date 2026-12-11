<?php

namespace App\Service\Endpoint;

use App\Entity\Endpoint;
use App\Enum\EndpointLifetimeEnum;
use App\Enum\EndpointStatusEnum;
use App\Repository\EndpointRepository;

final readonly class EndpointCreator
{
    public function __construct(
        private EndpointRepository $endpointRepository,
    ) {
    }

    public function create(Endpoint $endpoint, EndpointLifetimeEnum $lifetime, \DateTimeImmutable $now): void
    {
        $endpoint->setCreatedAt($now);
        $endpoint->setExpiresAt($lifetime->expiresAt($now));
        $endpoint->setStatus(EndpointStatusEnum::ACTIVE);

        $this->endpointRepository->save($endpoint, true);
    }
}
