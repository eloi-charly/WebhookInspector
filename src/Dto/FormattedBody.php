<?php

namespace App\Dto;

use App\Enum\BodyFormatEnum;

final readonly class FormattedBody
{
    /**
     * @param array<string, mixed> $fields
     */
    public function __construct(
        public BodyFormatEnum $format,
        public ?string $content = null,
        public array $fields = [],
    ) {
    }

    public function isBinary(): bool
    {
        return BodyFormatEnum::BINARY === $this->format;
    }

    public function isEmpty(): bool
    {
        return BodyFormatEnum::EMPTY === $this->format;
    }
}
