<?php

namespace App\Dto;

use App\Entity\HmacConfiguration;

final readonly class HmacValidationCheck
{
    public function __construct(
        public HmacConfiguration $configuration,
        public HmacValidationResult $result,
    ) {
    }
}
