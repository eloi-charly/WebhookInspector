<?php

namespace App\Controller;

use App\Entity\Endpoint;
use App\Enum\EndpointLifetimeEnum;
use App\Enum\EndpointStatusEnum;
use App\Form\CreateEndpointType;
use App\Form\EndpointType;
use App\Repository\CapturedRequestRepository;
use App\Repository\EndpointRepository;
use App\Repository\HmacConfigurationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

#[Route('/endpoint')]
final class EndpointController extends AbstractController
{
    #[Route(name: 'app_endpoint_index', methods: ['GET'])]
    public function index(EndpointRepository $endpointRepository): Response
    {
        return $this->render('endpoint/index.html.twig', [
            'endpoints' => $endpointRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_endpoint_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        EndpointRepository $endpointRepository,
    ): Response {
        $endpoint = new Endpoint();
        $form = $this->createForm(CreateEndpointType::class, $endpoint);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var EndpointLifetimeEnum $lifetime */
            $lifetime = $form->get('lifetime')->getData();
            $now = new \DateTimeImmutable();

            $endpoint->setCreatedAt($now);
            $endpoint->setExpiresAt($lifetime->expiresAt($now));
            $endpoint->setStatus(EndpointStatusEnum::ACTIVE);

            $entityManager->persist($endpoint);
            $entityManager->flush();

            return $this->redirectToRoute('app_endpoint_new', [
                'created' => $endpoint->getId(),
            ], Response::HTTP_SEE_OTHER);
        }

        $createdEndpoint = null;
        $createdId = $request->query->getString('created');

        if (Uuid::isValid($createdId)) {
            $createdEndpoint = $endpointRepository->find(Uuid::fromString($createdId));
        }

        return $this->render('endpoint/new.html.twig', [
            'endpoint' => $endpoint,
            'form' => $form,
            'createdEndpoint' => $createdEndpoint,
        ]);
    }

    #[Route('/{id}', name: 'app_endpoint_show', methods: ['GET'])]
    public function show(
        Endpoint $endpoint,
        CapturedRequestRepository $capturedRequestRepository,
        HmacConfigurationRepository $hmacConfigurationRepository,
    ): Response {
        return $this->render('endpoint/show.html.twig', [
            'endpoint' => $endpoint,
            'recentRequests' => $capturedRequestRepository->findRecent(10, $endpoint),
            'requestCount' => $capturedRequestRepository->countByEndpoint($endpoint),
            'hmacConfigurations' => $hmacConfigurationRepository->findByEndpoint($endpoint),
        ]);
    }

    #[Route('/{id}/requests/clear', name: 'app_endpoint_clear_requests', methods: ['POST'])]
    public function clearRequests(
        Request $request,
        Endpoint $endpoint,
        CapturedRequestRepository $capturedRequestRepository,
    ): Response {
        if (!$this->isCsrfTokenValid('clear_requests'.$endpoint->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $deletedRequests = $capturedRequestRepository->deleteAllByEndpoint($endpoint);
        $this->addFlash(
            'success',
            sprintf('%d requête%s supprimée%s.', $deletedRequests, $deletedRequests > 1 ? 's' : '', $deletedRequests > 1 ? 's' : ''),
        );

        return $this->redirectToRoute('app_endpoint_show', [
            'id' => $endpoint->getId(),
        ], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/toggle', name: 'app_endpoint_toggle', methods: ['POST'])]
    public function toggle(Request $request, Endpoint $endpoint, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('toggle'.$endpoint->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        if (EndpointStatusEnum::ACTIVE === $endpoint->getStatus()) {
            $endpoint->setStatus(EndpointStatusEnum::DISABLED);
        } elseif (EndpointStatusEnum::DISABLED === $endpoint->getStatus()) {
            $endpoint->setStatus(EndpointStatusEnum::ACTIVE);
        }

        $entityManager->flush();

        return $this->redirectToRoute('app_endpoint_show', [
            'id' => $endpoint->getId(),
        ], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/edit', name: 'app_endpoint_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Endpoint $endpoint, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(EndpointType::class, $endpoint);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_endpoint_show', [
                'id' => $endpoint->getId(),
            ], Response::HTTP_SEE_OTHER);
        }

        return $this->render('endpoint/edit.html.twig', [
            'endpoint' => $endpoint,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_endpoint_delete', methods: ['POST'])]
    public function delete(Request $request, Endpoint $endpoint, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$endpoint->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($endpoint);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_endpoint_index', [], Response::HTTP_SEE_OTHER);
    }
}
