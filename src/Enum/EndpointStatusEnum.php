<?php

namespace App\Enum;

enum EndpointStatusEnum: string
{
    case ACTIVE = 'ACTIVE';
    case DISABLED = 'DISABLED';
    case EXPIRED = 'EXPIRED';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Actif',
            self::DISABLED => 'Désactivé',
            self::EXPIRED => 'Expiré',
        };
    }
}
