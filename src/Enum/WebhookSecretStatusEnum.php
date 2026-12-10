<?php

namespace App\Enum;

enum WebhookSecretStatusEnum: string
{
    case CONFIGURED = 'configured';
    case MISSING = 'missing';
    case UNDECRYPTABLE = 'undecryptable';

    public function label(): string
    {
        return match ($this) {
            self::CONFIGURED => 'Secret enregistré',
            self::MISSING => 'Secret manquant',
            self::UNDECRYPTABLE => 'Secret illisible',
        };
    }
}
