<?php

namespace App\Service\Hmac;

use App\Dto\HmacSecretStatusSummary;
use App\Entity\HmacConfiguration;
use App\Enum\WebhookSecretStatusEnum;

final readonly class HmacSecretStatusPresenter
{
    public function __construct(
        private HmacSecretCipher $secretCipher,
    ) {
    }

    /**
     * @param iterable<HmacConfiguration> $configurations
     */
    public function present(iterable $configurations): HmacSecretStatusSummary
    {
        $rows = [];
        $configuredCount = 0;
        $missingCount = 0;
        $undecryptableCount = 0;

        foreach ($configurations as $configuration) {
            if (!$configuration->hasSecret()) {
                $status = WebhookSecretStatusEnum::MISSING;
                ++$missingCount;
            } elseif ($this->secretCipher->canDecrypt((string) $configuration->getEncryptedSecret())) {
                $status = WebhookSecretStatusEnum::CONFIGURED;
                ++$configuredCount;
            } else {
                $status = WebhookSecretStatusEnum::UNDECRYPTABLE;
                ++$undecryptableCount;
            }

            $rows[] = [
                'configuration' => $configuration,
                'secretStatus' => $status,
            ];
        }

        return new HmacSecretStatusSummary(
            $rows,
            $configuredCount,
            $missingCount,
            $undecryptableCount,
            $this->secretCipher->isConfigured(),
        );
    }
}
