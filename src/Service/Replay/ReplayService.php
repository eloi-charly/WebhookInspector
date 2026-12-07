<?php

namespace App\Service\Replay;

use App\Dto\ReplayData;
use App\Entity\CapturedRequest;
use App\Entity\Replay;
use App\Enum\ReplayErrorTypeEnum;
use App\Repository\ReplayRepository;
use App\Service\CapturedRequest\RawHttpInputParser;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\TimeoutExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class ReplayService
{
    public const int MAX_RESPONSE_BODY_BYTES = 65536;
    public const int TIMEOUT_SECONDS = 10;

    public function __construct(
        #[Autowire(service: 'replay.http_client')]
        private HttpClientInterface $httpClient,
        private ReplayRepository $replayRepository,
        private RawHttpInputParser $inputParser,
    ) {
    }

    public function replay(CapturedRequest $capturedRequest, ReplayData $data): Replay
    {
        $headers = $this->inputParser->parseHeaders($data->headers);

        $replay = (new Replay())
            ->setCapturedRequest($capturedRequest)
            ->setMethod($data->method)
            ->setDestinationUrl($data->destinationUrl)
            ->setHeader($headers)
            ->setBody($data->body)
            ->setCreatedAt(new \DateTimeImmutable());

        $startedAt = hrtime(true);

        try {
            $response = $this->httpClient->request($data->method, $data->destinationUrl, [
                'headers' => $this->inputParser->filterReplayHeaders($headers),
                'body' => $data->body,
                'max_redirects' => 0,
                'timeout' => self::TIMEOUT_SECONDS,
                'max_duration' => self::TIMEOUT_SECONDS,
            ]);

            $replay
                ->setResponseStatus($response->getStatusCode())
                ->setResponseHeaders($response->getHeaders(false))
                ->setResponseBody($this->truncateResponseBody($response->getContent(false)))
                ->setDurationMs($this->elapsedMilliseconds($startedAt));
        } catch (TimeoutExceptionInterface) {
            $this->recordError(
                $replay,
                ReplayErrorTypeEnum::TIMEOUT,
                sprintf('Le délai maximal de %d secondes est dépassé.', self::TIMEOUT_SECONDS),
                $startedAt,
            );
        } catch (TransportExceptionInterface $exception) {
            if (str_contains($exception->getMessage(), 'is blocked for')) {
                $this->recordError(
                    $replay,
                    ReplayErrorTypeEnum::SSRF,
                    'La destination est bloquée par la protection SSRF : les adresses locales, privées, réservées et les services de métadonnées ne sont pas autorisés.',
                    $startedAt,
                );
            } else {
                $this->recordError(
                    $replay,
                    ReplayErrorTypeEnum::NETWORK,
                    'Impossible de joindre la destination : '.$exception->getMessage(),
                    $startedAt,
                );
            }
        } catch (\InvalidArgumentException $exception) {
            $this->recordError($replay, ReplayErrorTypeEnum::INVALID, $exception->getMessage(), $startedAt);
        }

        $this->replayRepository->save($replay, true);

        return $replay;
    }

    private function recordError(Replay $replay, ReplayErrorTypeEnum $type, string $message, int $startedAt): void
    {
        $replay
            ->setResponseStatus(null)
            ->setResponseHeaders(null)
            ->setResponseBody(null)
            ->setDurationMs($this->elapsedMilliseconds($startedAt))
            ->setErrorType($type)
            ->setError($message);
    }

    private function elapsedMilliseconds(int $startedAt): int
    {
        return max(1, (int) round((hrtime(true) - $startedAt) / 1_000_000));
    }

    private function truncateResponseBody(string $body): string
    {
        if (\strlen($body) <= self::MAX_RESPONSE_BODY_BYTES) {
            return $body;
        }

        return substr($body, 0, self::MAX_RESPONSE_BODY_BYTES).'…';
    }
}
