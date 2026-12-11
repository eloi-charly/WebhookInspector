<?php

namespace App\Controller;

use App\Repository\EndpointRepository;
use App\Repository\HmacConfigurationRepository;
use App\Service\Hmac\HmacSecretStatusPresenter;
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
        HmacSecretStatusPresenter $secretStatusPresenter,
    ): Response {
        $summary = $secretStatusPresenter->present($hmacConfigurationRepository->findForIndex());

        return $this->render('settings/index.html.twig', [
            'secretRows' => $summary->rows,
            'configurationCount' => \count($summary->rows),
            'configuredSecretCount' => $summary->configuredCount,
            'missingSecretCount' => $summary->missingCount,
            'undecryptableSecretCount' => $summary->undecryptableCount,
            'endpointCount' => $endpointRepository->count([]),
            'masterSecretConfigured' => $summary->masterSecretConfigured,
        ]);
    }
}
