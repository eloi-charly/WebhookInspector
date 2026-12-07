<?php

namespace App\Service\CapturedRequest;

use App\Dto\ReplayData;
use App\Entity\CapturedRequest;
use App\Entity\Replay;
use App\Repository\ReplayRepository;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class ReplayService
{
    public const int MAX_RESPONSE_BODY_BYTES = 65536;

    public function __construct(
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

        try {
            $response = $this->httpClient->request($data->method, $data->destinationUrl, [
                'headers' => $this->inputParser->filterReplayHeaders($headers),
                'body' => $data->body,
                'max_redirects' => 0,
                'timeout' => 15,
                'max_duration' => 30,
            ]);

            $replay->setResponseStatus($response->getStatusCode());
            $replay->setResponseBody($this->truncateResponseBody($response->getContent(false)));
        } catch (TransportExceptionInterface|\InvalidArgumentException $exception) {
            $replay->setError($exception->getMessage());
        }

        $this->replayRepository->save($replay, true);

        return $replay;
    }

    private function truncateResponseBody(string $body): string
    {
        if (\strlen($body) <= self::MAX_RESPONSE_BODY_BYTES) {
            return $body;
        }

        return substr($body, 0, self::MAX_RESPONSE_BODY_BYTES).'…';
    }
}
