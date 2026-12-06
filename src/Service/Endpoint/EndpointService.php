<?php

namespace App\Service\Endpoint;

use App\Entity\Endpoint;
use App\Repository\EndpointRepository;

readonly class EndpointService
{
    public function __construct(
        private EndpointRepository $endpointRepository,
    ) {
    }

    /**
     * Get all endpoints.
     *
     * @return Endpoint[]
     */
    public function getAllEndpoints()
    {
        return $this->endpointRepository->findBy([]);
    }
}
