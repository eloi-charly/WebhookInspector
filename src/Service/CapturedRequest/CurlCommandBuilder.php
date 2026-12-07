<?php

namespace App\Service\CapturedRequest;

use App\Entity\CapturedRequest;

final class CurlCommandBuilder
{
    /**
     * @var list<string>
     */
    private const array EXCLUDED_HEADERS = [
        'connection',
        'content-length',
        'host',
        'transfer-encoding',
    ];

    public function build(CapturedRequest $capturedRequest, string $webhookUrl): string
    {
        $url = $this->appendQueryString($webhookUrl, $capturedRequest->getQueryParameters());
        $command = sprintf('curl -X %s %s', $capturedRequest->getMethod() ?? 'GET', $this->quote($url));

        foreach ($capturedRequest->getHeader() as $name => $values) {
            if (in_array(strtolower($name), self::EXCLUDED_HEADERS, true)) {
                continue;
            }

            foreach ($values as $value) {
                $command .= sprintf(" \\\n  -H %s", $this->quote($name.': '.(string) $value));
            }
        }

        if ('' !== $capturedRequest->getBody()) {
            $command .= sprintf(" \\\n  --data-raw %s", $this->quote($capturedRequest->getBody()));
        }

        return $command;
    }

    /**
     * @param array<string, mixed> $queryParameters
     */
    private function appendQueryString(string $url, array $queryParameters): string
    {
        if ([] === $queryParameters) {
            return $url;
        }

        $queryString = http_build_query($queryParameters, '', '&', \PHP_QUERY_RFC3986);

        if ('' === $queryString) {
            return $url;
        }

        return $url.(str_contains($url, '?') ? '&' : '?').$queryString;
    }

    private function quote(string $value): string
    {
        return "'".str_replace("'", "'\\''", $value)."'";
    }
}
