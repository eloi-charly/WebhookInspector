<?php

namespace App\Enum;

enum EndpointLifetimeEnum: string
{
    case ONE_HOUR = '1h';
    case ONE_DAY = '24h';
    case SEVEN_DAYS = '7d';
    case THIRTY_DAYS = '30d';
    case INFINITE = 'infinite';

    public function label(): string
    {
        return match ($this) {
            self::ONE_HOUR => '1 heure',
            self::ONE_DAY => '24 heures',
            self::SEVEN_DAYS => '7 jours',
            self::THIRTY_DAYS => '30 jours',
            self::INFINITE => '∞',
        };
    }

    public function expiresAt(\DateTimeImmutable $createdAt): ?\DateTimeImmutable
    {
        return match ($this) {
            self::ONE_HOUR => $createdAt->modify('+1 hour'),
            self::ONE_DAY => $createdAt->modify('+1 day'),
            self::SEVEN_DAYS => $createdAt->modify('+7 days'),
            self::THIRTY_DAYS => $createdAt->modify('+30 days'),
            self::INFINITE => null,
        };
    }
}
