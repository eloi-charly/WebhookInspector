<?php

namespace App\Controller;

use App\Repository\CapturedRequestRepository;
use App\Repository\EndpointRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(
        EndpointRepository $endpointRepository,
        CapturedRequestRepository $capturedRequestRepository,
    ): Response {
        $now = new \DateTimeImmutable();

        return $this->render('home/index.html.twig', [
            'endpoints' => $endpointRepository->findBy([], ['createdAt' => 'DESC'], 4),
            'endpointCount' => $endpointRepository->count([]),
            'activeEndpointCount' => $endpointRepository->countActive($now),
            'requestCount' => $capturedRequestRepository->countAll(),
            'todayRequestCount' => $capturedRequestRepository->countSince($now->setTime(0, 0)),
            'recentRequests' => $capturedRequestRepository->findRecent(4),
        ]);
    }
}
