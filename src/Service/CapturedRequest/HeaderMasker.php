<?php

namespace App\Service\CapturedRequest;

final class HeaderMasker
{
    /**
     * @var list<string>
     */
    private const array SENSITIVE_HEADERS = [
        'authorization',
        'cookie',
        'proxy-authorization',
        'set-cookie',
        'x-api-key',
        'x-auth-token',
        'x-csrf-token',
    ];

    public function isSensitive(string $headerName): bool
    {
        $normalizedName = strtolower($headerName);

        if (in_array($normalizedName, self::SENSITIVE_HEADERS, true)) {
            return true;
        }

        return str_contains($normalizedName, 'authorization')
            || str_contains($normalizedName, 'api-key')
            || str_contains($normalizedName, 'secret');
    }

    public function mask(string $headerName, string $headerValue): string
    {
        if (!$this->isSensitive($headerName)) {
            return $headerValue;
        }

        return '••••••••';
    }
}
