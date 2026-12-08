<?php

namespace App\Controller;

use App\Repository\CapturedRequestRepository;
use App\Repository\EndpointRepository;
use App\Repository\ReplayRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'app_dashboard', methods: ['GET'])]
    public function __invoke(
        EndpointRepository $endpointRepository,
        CapturedRequestRepository $capturedRequestRepository,
        ReplayRepository $replayRepository,
    ): Response {
        $now = new \DateTimeImmutable();

        return $this->render('dashboard/index.html.twig', [
            'endpoints' => $endpointRepository->findBy([], ['createdAt' => 'DESC'], 4),
            'endpointCount' => $endpointRepository->count([]),
            'activeEndpointCount' => $endpointRepository->countActive($now),
            'requestCount' => $capturedRequestRepository->countAll(),
            'todayRequestCount' => $capturedRequestRepository->countSince($now->setTime(0, 0)),
            'replayCount' => $replayRepository->countAll(),
            'recentRequests' => $capturedRequestRepository->findRecent(4),
        ]);
    }
}
