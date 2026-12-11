<?php

namespace App\Service\Endpoint;

use App\Entity\Endpoint;
use App\Repository\EndpointRepository;

final readonly class EndpointService
{
    public function __construct(
        private EndpointRepository $endpointRepository,
    ) {
    }

    /**
     * Retourne tous les endpoints.
     *
     * @return list<Endpoint>
     */
    public function getAllEndpoints(): array
    {
        return $this->endpointRepository->findBy([]);
    }
}
