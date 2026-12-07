<?php

namespace App\Enum;

enum ReplayErrorTypeEnum: string
{
    case SSRF = 'ssrf';
    case TIMEOUT = 'timeout';
    case NETWORK = 'network';
    case INVALID = 'invalid';

    public function label(): string
    {
        return match ($this) {
            self::SSRF => 'Refusé (SSRF)',
            self::TIMEOUT => 'Délai dépassé',
            self::NETWORK => 'Erreur réseau',
            self::INVALID => 'Requête invalide',
        };
    }
}
