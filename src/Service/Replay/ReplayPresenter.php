<?php

namespace App\Service\Replay;

use App\Dto\FormattedBody;
use App\Entity\Replay;
use App\Service\CapturedRequest\HeaderMasker;
use App\Service\CapturedRequest\RequestBodyFormatter;

final readonly class ReplayPresenter
{
    public function __construct(
        private HeaderMasker $headerMasker,
        private RequestBodyFormatter $bodyFormatter,
    ) {
    }

    /**
     * @return array{
     *     requestHeaders: list<array{name: string, value: string, sensitive: bool}>,
     *     responseHeaders: list<array{name: string, value: string, sensitive: bool}>,
     *     requestBody: FormattedBody,
     *     responseBody: FormattedBody
     * }
     */
    public function present(Replay $replay): array
    {
        return [
            'requestHeaders' => $this->formatHeaders($replay->getHeader()),
            'responseHeaders' => $this->formatHeaders($replay->getResponseHeaders()),
            'requestBody' => $this->bodyFormatter->format(
                $this->findHeader($replay->getHeader(), 'content-type'),
                $replay->getBody(),
            ),
            'responseBody' => $this->bodyFormatter->format(
                $this->findHeader($replay->getResponseHeaders(), 'content-type'),
                $replay->getResponseBody() ?? '',
            ),
        ];
    }

    /**
     * @param array<string, list<string>> $headers
     *
     * @return list<array{name: string, value: string, sensitive: bool}>
     */
    private function formatHeaders(array $headers): array
    {
        $formattedHeaders = [];

        foreach ($headers as $name => $values) {
            $value = implode(', ', array_map(
                static fn (string $headerValue): string => $headerValue,
                $values,
            ));

            $formattedHeaders[] = [
                'name' => $name,
                'value' => $this->headerMasker->mask($name, $value),
                'sensitive' => $this->headerMasker->isSensitive($name),
            ];
        }

        return $formattedHeaders;
    }

    /**
     * @param array<string, list<string>> $headers
     */
    private function findHeader(array $headers, string $name): ?string
    {
        foreach ($headers as $headerName => $values) {
            if (strtolower($headerName) === $name) {
                return $values[0] ?? null;
            }
        }

        return null;
    }
}
