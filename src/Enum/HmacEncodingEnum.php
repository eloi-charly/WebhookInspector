<?php

namespace App\Enum;

enum HmacEncodingEnum: string
{
    case BASE64 = 'base64';
    case HEX = 'hex';

    public function label(): string
    {
        return match ($this) {
            self::BASE64 => 'BASE64',
            self::HEX => 'HEX',
        };
    }
}
