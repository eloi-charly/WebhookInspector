<?php

namespace App\Enum;

enum HmacValidationStatusEnum: string
{
    case VALID = 'valid';
    case INVALID = 'invalid';
    case SIGNATURE_MISSING = 'signature_missing';
    case CONFIGURATION_INCOMPLETE = 'configuration_incomplete';

    public function label(): string
    {
        return match ($this) {
            self::VALID => 'VALID',
            self::INVALID => 'INVALID',
            self::SIGNATURE_MISSING => 'SIGNATURE ABSENTE',
            self::CONFIGURATION_INCOMPLETE => 'CONFIGURATION INCOMPLÈTE',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::VALID => 'status-active',
            self::INVALID => 'status-error',
            self::SIGNATURE_MISSING => 'status-expired',
            self::CONFIGURATION_INCOMPLETE => 'status-disabled',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::VALID => 'La signature reçue correspond à la signature calculée.',
            self::INVALID => 'La signature reçue ne correspond pas. Vérifiez le secret, l’algorithme, l’encodage et le préfixe.',
            self::SIGNATURE_MISSING => 'L’en-tête de signature configuré est absent de la requête.',
            self::CONFIGURATION_INCOMPLETE => 'Aucun secret ou en-tête de signature n’est défini. Complétez la configuration avant de réessayer.',
        };
    }
}
