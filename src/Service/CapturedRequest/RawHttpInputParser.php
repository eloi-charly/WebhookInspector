<?php

namespace App\Service\CapturedRequest;

final class RawHttpInputParser
{
    /**
     * @var list<string>
     */
    private const array EXCLUDED_REPLAY_HEADERS = [
        'connection',
        'content-length',
        'host',
        'transfer-encoding',
    ];

    /**
     * @return array<string, list<string>>
     */
    public function parseHeaders(string $rawHeaders): array
    {
        $headers = [];

        foreach (preg_split('/\R/', $rawHeaders) ?: [] as $index => $line) {
            $line = trim($line);

            if ('' === $line) {
                continue;
            }

            if (!str_contains($line, ':')) {
                throw new \InvalidArgumentException(sprintf('Ligne %d invalide : « %s ». Utilisez le format Nom: valeur.', $index + 1, $line));
            }

            [$name, $value] = explode(':', $line, 2);
            $name = trim($name);
            $value = trim($value);

            if ('' === $name || 1 !== preg_match('/^[!#$%&\'*+\-.^_`|~0-9A-Za-z]+$/', $name)) {
                throw new \InvalidArgumentException(sprintf('Nom de header invalide : « %s ».', $name));
            }

            if (str_contains($value, "\r") || str_contains($value, "\n")) {
                throw new \InvalidArgumentException(sprintf('Valeur invalide pour le header « %s ».', $name));
            }

            $headers[$name][] = $value;
        }

        return $headers;
    }

    /**
     * @return array<string, mixed>
     */
    public function parseQueryParameters(string $rawQueryParameters): array
    {
        $queryParameters = [];
        $rawQueryParameters = ltrim(trim($rawQueryParameters), '?');

        if ('' !== $rawQueryParameters) {
            parse_str($rawQueryParameters, $queryParameters);
        }

        return $queryParameters;
    }

    /**
     * @param array<string, array<int, string|null>> $headers
     */
    public function formatHeaders(array $headers): string
    {
        $lines = [];

        foreach ($headers as $name => $values) {
            foreach ($values as $value) {
                $lines[] = $name.': '.(string) $value;
            }
        }

        return implode("\n", $lines);
    }

    /**
     * @param array<string, array<int, string|null>> $headers
     *
     * @return array<string, list<string>>
     */
    public function filterReplayHeaders(array $headers): array
    {
        $filteredHeaders = [];

        foreach ($headers as $name => $values) {
            if (in_array(strtolower($name), self::EXCLUDED_REPLAY_HEADERS, true)) {
                continue;
            }

            $filteredHeaders[$name] = array_map(
                static fn (?string $value): string => (string) $value,
                array_values($values),
            );
        }

        return $filteredHeaders;
    }

    /**
     * @param array<string, list<string>> $headers
     *
     * @return array<string, string>
     */
    public function toServerHeaders(array $headers): array
    {
        $serverHeaders = [];

        foreach ($headers as $name => $values) {
            $serverKey = strtoupper(str_replace('-', '_', $name));

            foreach ($values as $value) {
                if ('CONTENT_TYPE' === $serverKey || 'CONTENT_LENGTH' === $serverKey) {
                    $serverHeaders[$serverKey] = $value;

                    continue;
                }

                $serverHeaders['HTTP_'.$serverKey] = $value;
            }
        }

        return $serverHeaders;
    }
}
