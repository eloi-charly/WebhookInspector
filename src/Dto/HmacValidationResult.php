<?php

namespace App\Dto;

use App\Enum\HmacValidationStatusEnum;

final readonly class HmacValidationResult
{
    public function __construct(
        public HmacValidationStatusEnum $status,
        public string $signatureHeader,
        public ?string $receivedSignature = null,
        public ?string $computedSignature = null,
    ) {
    }

    public function isValid(): bool
    {
        return HmacValidationStatusEnum::VALID === $this->status;
    }
}
