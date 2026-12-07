<?php

namespace App\Service\CapturedRequest;

use App\Dto\FormattedBody;
use App\Enum\BodyFormatEnum;

final class RequestBodyFormatter
{
    /**
     * @var list<string>
     */
    private const array BINARY_MIME_PREFIXES = [
        'audio/',
        'font/',
        'image/',
        'video/',
    ];

    /**
     * @var list<string>
     */
    private const array BINARY_MIME_TYPES = [
        'application/gzip',
        'application/octet-stream',
        'application/pdf',
        'application/zip',
    ];

    public function format(?string $contentType, string $body): FormattedBody
    {
        if ('' === trim($body)) {
            return new FormattedBody(BodyFormatEnum::EMPTY);
        }

        $mimeType = $this->normalizeMimeType($contentType);

        if ($this->isBinaryMimeType($mimeType)) {
            return new FormattedBody(BodyFormatEnum::BINARY);
        }

        if ($this->looksLikeJson($mimeType, $body)) {
            try {
                $decoded = json_decode($body, true, 512, \JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                return new FormattedBody(BodyFormatEnum::INVALID, $body);
            }

            $formatted = json_encode(
                $decoded,
                \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE,
            );

            return new FormattedBody(BodyFormatEnum::JSON, false === $formatted ? $body : $formatted);
        }

        if (str_contains($mimeType, 'xml')) {
            return new FormattedBody(BodyFormatEnum::XML, $this->prettyPrintXml($body) ?? $body);
        }

        if ('application/x-www-form-urlencoded' === $mimeType) {
            $fields = [];
            parse_str($body, $fields);

            return new FormattedBody(BodyFormatEnum::FORM, null, $fields);
        }

        if ($this->isText($body)) {
            return new FormattedBody(BodyFormatEnum::TEXT, $body);
        }

        return new FormattedBody(BodyFormatEnum::BINARY);
    }

    private function normalizeMimeType(?string $contentType): string
    {
        if (null === $contentType) {
            return '';
        }

        return strtolower(trim(explode(';', $contentType, 2)[0]));
    }

    private function isBinaryMimeType(string $mimeType): bool
    {
        if (in_array($mimeType, self::BINARY_MIME_TYPES, true)) {
            return true;
        }

        foreach (self::BINARY_MIME_PREFIXES as $prefix) {
            if (str_starts_with($mimeType, $prefix)) {
                return true;
            }
        }

        return false;
    }

    private function looksLikeJson(string $mimeType, string $body): bool
    {
        if (str_contains($mimeType, 'json')) {
            return true;
        }

        $trimmedBody = ltrim($body);

        return str_starts_with($trimmedBody, '{') || str_starts_with($trimmedBody, '[');
    }

    private function isText(string $body): bool
    {
        if (1 !== preg_match('//u', $body)) {
            return false;
        }

        return 1 !== preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $body);
    }

    private function prettyPrintXml(string $body): ?string
    {
        $previousUseErrors = libxml_use_internal_errors(true);
        $document = new \DOMDocument();

        try {
            if (!$document->loadXML($body, \LIBXML_NONET | \LIBXML_NOERROR | \LIBXML_NOWARNING)) {
                return null;
            }

            $document->formatOutput = true;
            $formatted = $document->saveXML();

            if (false === $formatted) {
                return null;
            }

            return preg_replace('/^<\?xml[^>]*\?>\s*/', '', $formatted) ?? $formatted;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousUseErrors);
        }
    }
}
