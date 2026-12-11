<?php

namespace App\Service\CapturedRequest;

use App\Dto\HmacValidationCheck;
use App\Entity\CapturedRequest;
use App\Entity\Endpoint;
use App\Repository\HmacConfigurationRepository;
use App\Service\Hmac\HmacValidator;

final readonly class CapturedRequestHmacChecker
{
    public function __construct(
        private HmacConfigurationRepository $hmacConfigurationRepository,
        private HmacValidator $hmacValidator,
    ) {
    }

    /**
     * @return list<HmacValidationCheck>
     */
    public function checkAll(CapturedRequest $capturedRequest, Endpoint $endpoint): array
    {
        $checks = [];

        foreach ($this->hmacConfigurationRepository->findByEndpoint($endpoint) as $configuration) {
            $checks[] = new HmacValidationCheck(
                $configuration,
                $this->hmacValidator->validate($capturedRequest, $configuration),
            );
        }

        return $checks;
    }
}
