<?php

namespace App\Enum;

enum HmacAlgorithmEnum: string
{
    case SHA256 = 'sha256';
    case SHA512 = 'sha512';

    public function label(): string
    {
        return match ($this) {
            self::SHA256 => 'HMAC-SHA256',
            self::SHA512 => 'HMAC-SHA512',
        };
    }

    public function hashAlgorithm(): string
    {
        return $this->value;
    }
}
