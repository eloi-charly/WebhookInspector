<?php

namespace App\Dto;

use App\Entity\CapturedRequest;

final readonly class TestRequestResult
{
    public function __construct(
        public int $statusCode,
        public ?CapturedRequest $capturedRequest,
        public string $responseBody = '',
    ) {
    }

    public function wasCaptured(): bool
    {
        return null !== $this->capturedRequest;
    }
}
