<?php

namespace App\Service\CapturedRequest;

use App\Dto\FormattedBody;
use App\Entity\CapturedRequest;

final readonly class CapturedRequestPresenter
{
    public function __construct(
        private HeaderMasker $headerMasker,
        private RequestBodyFormatter $bodyFormatter,
        private CurlCommandBuilder $curlCommandBuilder,
    ) {
    }

    /**
     * @return array{
     *     headers: list<array{name: string, value: string, sensitive: bool}>,
     *     rawHeaders: string,
     *     queryParameters: list<array{name: string, value: string}>,
     *     body: FormattedBody,
     *     curl: string
     * }
     */
    public function present(CapturedRequest $capturedRequest, string $webhookUrl): array
    {
        $headers = [];
        $rawHeaders = [];

        foreach ($capturedRequest->getHeader() as $name => $values) {
            $value = implode(', ', array_map(
                static fn (?string $headerValue): string => (string) $headerValue,
                $values,
            ));
            $sensitive = $this->headerMasker->isSensitive($name);

            $headers[] = [
                'name' => $name,
                'value' => $this->headerMasker->mask($name, $value),
                'sensitive' => $sensitive,
            ];
            $rawHeaders[] = $name.': '.$value;
        }

        $queryParameters = [];

        foreach ($capturedRequest->getQueryParameters() as $name => $value) {
            $queryParameters[] = [
                'name' => (string) $name,
                'value' => $this->stringifyValue($value),
            ];
        }

        return [
            'headers' => $headers,
            'rawHeaders' => implode("\n", $rawHeaders),
            'queryParameters' => $queryParameters,
            'body' => $this->bodyFormatter->format(
                $capturedRequest->getContentType(),
                $capturedRequest->getBody(),
            ),
            'curl' => $this->curlCommandBuilder->build($capturedRequest, $webhookUrl),
        ];
    }

    private function stringifyValue(mixed $value): string
    {
        if (is_array($value)) {
            $encoded = json_encode($value, \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE);

            return false === $encoded ? '' : $encoded;
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (null === $value) {
            return '';
        }

        return (string) $value;
    }
}
