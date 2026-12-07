<?php

namespace App\Controller;

use App\Entity\Endpoint;
use App\Enum\EndpointStatusEnum;
use App\Service\CapturedRequest\WebhookCaptureService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class WebhookController extends AbstractController
{
    #[Route('/webhooks/{id}', name: 'app_webhook_receive')]
    public function __invoke(
        Request $request,
        Endpoint $endpoint,
        WebhookCaptureService $captureService,
    ): Response {
        if (EndpointStatusEnum::ACTIVE !== $endpoint->getEffectiveStatus()) {
            return $this->json(['error' => 'Cet endpoint est expiré ou désactivé.'], Response::HTTP_GONE);
        }

        if ($captureService->isPayloadTooLarge($request)) {
            return $this->json(
                ['error' => 'Le payload dépasse la limite de 1 Mo.'],
                Response::HTTP_REQUEST_ENTITY_TOO_LARGE,
            );
        }

        if (!$endpoint->getAllowedMethods()->allows($request->getMethod())) {
            $capturedRequest = $captureService->capture($request, $endpoint, Response::HTTP_METHOD_NOT_ALLOWED);

            $response = $this->json(
                ['error' => 'Méthode HTTP non autorisée pour cet endpoint.'],
                Response::HTTP_METHOD_NOT_ALLOWED,
                ['Allow' => $endpoint->getAllowedMethods()->allowedMethodsHeader()],
            );
            $response->headers->set('X-Request-Id', $capturedRequest->getIdentifier());

            return $response;
        }

        $capturedRequest = $captureService->capture($request, $endpoint, Response::HTTP_OK);

        $response = $this->json(['status' => 'received']);
        $response->headers->set('X-Request-Id', $capturedRequest->getIdentifier());

        return $response;
    }
}
