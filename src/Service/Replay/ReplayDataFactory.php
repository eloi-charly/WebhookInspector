<?php

namespace App\Service\Replay;

use App\Dto\ReplayData;
use App\Entity\CapturedRequest;
use App\Entity\Replay;
use App\Repository\ReplayRepository;
use App\Service\CapturedRequest\RawHttpInputParser;

final readonly class ReplayDataFactory
{
    public function __construct(
        private RawHttpInputParser $inputParser,
        private ReplayRepository $replayRepository,
    ) {
    }

    public function fromCapturedRequest(CapturedRequest $capturedRequest): ReplayData
    {
        $data = new ReplayData();
        $data->capturedRequest = $capturedRequest;
        $data->method = $capturedRequest->getMethod() ?? 'POST';
        $data->headers = $this->inputParser->formatHeaders(
            $this->inputParser->filterReplayHeaders($capturedRequest->getHeader()),
        );
        $data->body = $capturedRequest->getBody();

        $latestReplay = $this->replayRepository->findLatestForRequest($capturedRequest);

        if (null !== $latestReplay) {
            $data->destinationUrl = $latestReplay->getDestinationUrl() ?? '';
        }

        return $data;
    }

    public function fromReplay(Replay $replay): ReplayData
    {
        $data = new ReplayData();
        $data->capturedRequest = $replay->getCapturedRequest();
        $data->method = $replay->getMethod() ?? 'POST';
        $data->destinationUrl = $replay->getDestinationUrl() ?? '';
        $data->headers = $this->inputParser->formatHeaders($replay->getHeader());
        $data->body = $replay->getBody();

        return $data;
    }
}
