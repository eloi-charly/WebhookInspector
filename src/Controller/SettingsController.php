<?php

namespace App\Controller;

use App\Enum\WebhookSecretStatusEnum;
use App\Repository\EndpointRepository;
use App\Repository\HmacConfigurationRepository;
use App\Service\Hmac\HmacSecretCipher;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/settings')]
final class SettingsController extends AbstractController
{
    #[Route('', name: 'app_settings', methods: ['GET'])]
    public function index(
        HmacConfigurationRepository $hmacConfigurationRepository,
        EndpointRepository $endpointRepository,
        HmacSecretCipher $secretCipher,
    ): Response {
        $secretRows = [];
        $configuredCount = 0;
        $missingCount = 0;
        $undecryptableCount = 0;

        foreach ($hmacConfigurationRepository->findForIndex() as $configuration) {
            if (!$configuration->hasSecret()) {
                $status = WebhookSecretStatusEnum::MISSING;
                ++$missingCount;
            } elseif ($secretCipher->canDecrypt((string) $configuration->getEncryptedSecret())) {
                $status = WebhookSecretStatusEnum::CONFIGURED;
                ++$configuredCount;
            } else {
                $status = WebhookSecretStatusEnum::UNDECRYPTABLE;
                ++$undecryptableCount;
            }

            $secretRows[] = [
                'configuration' => $configuration,
                'secretStatus' => $status,
            ];
        }

        return $this->render('settings/index.html.twig', [
            'secretRows' => $secretRows,
            'configurationCount' => \count($secretRows),
            'configuredSecretCount' => $configuredCount,
            'missingSecretCount' => $missingCount,
            'undecryptableSecretCount' => $undecryptableCount,
            'endpointCount' => $endpointRepository->count([]),
            'masterSecretConfigured' => $secretCipher->isConfigured(),
        ]);
    }
}
