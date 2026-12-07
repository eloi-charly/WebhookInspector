<?php

namespace App\Controller;

use App\Entity\Endpoint;
use App\Enum\EndpointStatusEnum;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class WebhookController extends AbstractController
{
    #[Route('/webhooks/{id}', name: 'app_webhook_receive')]
    public function __invoke(Request $request, Endpoint $endpoint): Response
    {
        $expiresAt = $endpoint->getExpiresAt();

        if (EndpointStatusEnum::ACTIVE !== $endpoint->getStatus() || (null !== $expiresAt && $expiresAt <= new \DateTimeImmutable())) {
            return $this->json(['error' => 'Cet endpoint est expiré ou désactivé.'], Response::HTTP_GONE);
        }

        if (!$endpoint->getAllowedMethods()->allows($request->getMethod())) {
            return $this->json(
                ['error' => 'Méthode HTTP non autorisée pour cet endpoint.'],
                Response::HTTP_METHOD_NOT_ALLOWED,
                ['Allow' => $endpoint->getAllowedMethods()->allowedMethodsHeader()],
            );
        }

        return $this->json(['status' => 'received']);
    }
}
