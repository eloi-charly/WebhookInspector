<?php

namespace App\Service\CapturedRequest;

use App\Dto\TestRequestData;
use App\Dto\TestRequestResult;
use App\Repository\CapturedRequestRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Uid\Uuid;

final readonly class TestRequestSender
{
    public function __construct(
        private HttpKernelInterface $httpKernel,
        private CapturedRequestRepository $capturedRequestRepository,
        private RawHttpInputParser $inputParser,
    ) {
    }

    public function send(TestRequestData $data): TestRequestResult
    {
        $endpoint = $data->endpoint;

        if (null === $endpoint) {
            throw new \InvalidArgumentException('Choisissez un endpoint.');
        }

        $queryParameters = $this->inputParser->parseQueryParameters($data->queryParameters);
        $headers = $this->inputParser->parseHeaders($data->headers);
        $server = $this->inputParser->toServerHeaders($headers);

        $server['REMOTE_ADDR'] = '127.0.0.1';
        $server['HTTP_USER_AGENT'] = 'Webhook Inspector (test)';

        $uri = '/webhooks/'.$endpoint->getId();

        if ([] !== $queryParameters) {
            $uri .= '?'.http_build_query($queryParameters);
        }

        $request = Request::create(
            $uri,
            $data->method,
            [],
            [],
            [],
            $server,
            $data->body,
        );

        $response = $this->httpKernel->handle($request, HttpKernelInterface::SUB_REQUEST);
        $requestId = $response->headers->get('X-Request-Id');
        $capturedRequest = null;

        if (null !== $requestId && str_starts_with($requestId, 'req_')) {
            $identifier = substr($requestId, 4);

            if (Uuid::isValid($identifier)) {
                $capturedRequest = $this->capturedRequestRepository->find(Uuid::fromString($identifier));
            }
        }

        return new TestRequestResult(
            $response->getStatusCode(),
            $capturedRequest,
            $response->getContent(),
        );
    }
}
