<?php

namespace App\Service\Listing;

use Symfony\Component\HttpFoundation\Request;

final readonly class QueryFilterParser
{
    public function date(string $value): ?\DateTimeImmutable
    {
        if (1 !== preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if (!$date instanceof \DateTimeImmutable) {
            return null;
        }

        $errors = \DateTimeImmutable::getLastErrors();

        if (false !== $errors && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) {
            return null;
        }

        return $date;
    }

    public function page(Request $request): int
    {
        return max(1, $request->query->getInt('page', 1));
    }
}
