<?php

namespace App\Service\CapturedRequest;

use App\Entity\CapturedRequest;
use App\Entity\Endpoint;
use App\Repository\CapturedRequestRepository;
use Symfony\Component\HttpFoundation\Request;

final readonly class WebhookCaptureService
{
    public const int MAX_BODY_BYTES = 1_048_576;

    public function __construct(
        private CapturedRequestRepository $capturedRequestRepository,
    ) {
    }

    public function capture(Request $request, Endpoint $endpoint, int $responseStatus): CapturedRequest
    {
        $body = $request->getContent();

        $capturedRequest = (new CapturedRequest())
            ->setEndpoint($endpoint)
            ->setMethod(strtoupper($request->getMethod()))
            ->setPath($request->getPathInfo())
            ->setHeader($request->headers->all())
            ->setQueryParameters($request->query->all())
            ->setIpAddress($request->getClientIp())
            ->setUserAgent($request->headers->get('User-Agent'))
            ->setBody($body)
            ->setContentType($request->headers->get('Content-Type'))
            ->setBodySize(\strlen($body))
            ->setResponseStatus($responseStatus)
            ->setReceivedAt(new \DateTimeImmutable());

        $endpoint->addCapturedRequest($capturedRequest);
        $this->capturedRequestRepository->save($capturedRequest, true);

        return $capturedRequest;
    }

    public function isPayloadTooLarge(Request $request): bool
    {
        $contentLength = $request->headers->get('Content-Length');

        if (null !== $contentLength && is_numeric($contentLength) && (int) $contentLength > self::MAX_BODY_BYTES) {
            return true;
        }

        $body = $request->getContent();

        return \strlen($body) > self::MAX_BODY_BYTES;
    }
}
