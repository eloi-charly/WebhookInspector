<?php

namespace App\Enum;

enum EndpointAllowedMethodsEnum: string
{
    // Add in this enum all verbs for HTTPS endpoints
    case ALL = 'ALL';
    case POST = 'POST';
    case GET = 'GET';
    case PUT = 'PUT';
    case PATCH = 'PATCH';
    case DELETE = 'DELETE';
    case OPTIONS = 'OPTIONS';

    public function label(): string
    {
        return match ($this) {
            self::ALL => 'Toutes les méthodes',
            self::POST => 'POST',
            self::GET => 'GET',
            self::PUT => 'PUT',
            self::PATCH => 'PATCH',
            self::DELETE => 'DELETE',
            self::OPTIONS => 'OPTIONS',
        };
    }

    public function allows(string $method): bool
    {
        return match ($this) {
            self::ALL => true,
            self::POST => 'POST' === $method,
            self::GET => 'GET' === $method,
            self::PUT => 'PUT' === $method,
            self::PATCH => 'PATCH' === $method,
            self::DELETE => 'DELETE' === $method,
            self::OPTIONS => 'OPTIONS' === $method,
        };
    }

    public function allowedMethodsHeader(): string
    {
        return match ($this) {
            self::ALL => 'GET, POST, PUT, PATCH, DELETE, OPTIONS',
            self::POST => 'POST',
            self::GET => 'GET',
            self::PUT => 'PUT',
            self::PATCH => 'PATCH',
            self::DELETE => 'DELETE',
            self::OPTIONS => 'OPTIONS',
        };
    }
}
