<?php

namespace App\Service\Hmac;

use App\Entity\HmacConfiguration;
use App\Repository\HmacConfigurationRepository;

final readonly class HmacConfigurationManager
{
    public function __construct(
        private HmacSecretCipher $secretCipher,
        private HmacConfigurationRepository $hmacConfigurationRepository,
    ) {
    }

    public function create(HmacConfiguration $configuration, string $plainSecret, \DateTimeImmutable $now): void
    {
        $configuration
            ->setEncryptedSecret($this->secretCipher->encrypt($plainSecret))
            ->setCreatedAt($now)
            ->setUpdatedAt($now);

        $this->hmacConfigurationRepository->save($configuration, true);
    }

    public function update(HmacConfiguration $configuration, string $plainSecret, \DateTimeImmutable $now): void
    {
        if ('' !== trim($plainSecret)) {
            $configuration->setEncryptedSecret($this->secretCipher->encrypt($plainSecret));
        }

        $configuration->setUpdatedAt($now);

        $this->hmacConfigurationRepository->save($configuration, true);
    }
}
