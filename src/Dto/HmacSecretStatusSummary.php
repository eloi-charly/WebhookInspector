<?php

namespace App\Dto;

use App\Entity\HmacConfiguration;
use App\Enum\WebhookSecretStatusEnum;

final readonly class HmacSecretStatusSummary
{
    /**
     * @param list<array{configuration: HmacConfiguration, secretStatus: WebhookSecretStatusEnum}> $rows
     */
    public function __construct(
        public array $rows,
        public int $configuredCount,
        public int $missingCount,
        public int $undecryptableCount,
        public bool $masterSecretConfigured,
    ) {
    }
}
