<?php

namespace App\Controller;

use App\Entity\Endpoint;
use App\Entity\HmacConfiguration;
use App\Form\HmacConfigurationType;
use App\Repository\EndpointRepository;
use App\Repository\HmacConfigurationRepository;
use App\Service\Hmac\HmacConfigurationManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

#[Route('/hmac')]
final class HmacConfigurationController extends AbstractController
{
    #[Route('', name: 'app_hmac_index', methods: ['GET'])]
    public function index(
        Request $request,
        HmacConfigurationRepository $hmacConfigurationRepository,
        EndpointRepository $endpointRepository,
    ): Response {
        $endpoint = $this->resolveEndpointFilter($request, $endpointRepository);

        return $this->render('hmac/index.html.twig', [
            'configurations' => $hmacConfigurationRepository->findForIndex($endpoint),
            'endpoints' => $endpointRepository->findBy([], ['createdAt' => 'DESC']),
            'filterEndpoint' => $endpoint,
        ]);
    }

    #[Route('/new', name: 'app_hmac_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EndpointRepository $endpointRepository,
        HmacConfigurationManager $hmacConfigurationManager,
    ): Response {
        $configuration = new HmacConfiguration();
        $endpoint = $this->resolveEndpointFilter($request, $endpointRepository);

        if (null !== $endpoint) {
            $configuration->setEndpoint($endpoint);
        }

        $form = $this->createForm(HmacConfigurationType::class, $configuration, [
            'include_endpoint' => true,
            'require_secret' => true,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $hmacConfigurationManager->create(
                $configuration,
                (string) $form->get('secret')->getData(),
                new \DateTimeImmutable(),
            );

            $this->addFlash(
                'success',
                sprintf('La configuration HMAC « %s » a été créée.', $configuration->getName()),
            );

            return $this->redirectToRoute(
                'app_hmac_index',
                $this->endpointParameters($configuration->getEndpoint()),
                Response::HTTP_SEE_OTHER,
            );
        }

        return $this->render('hmac/new.html.twig', [
            'form' => $form,
            'endpoint' => $endpoint,
            'hasEndpoints' => 0 < $endpointRepository->count([]),
        ]);
    }

    #[Route('/{id}/edit', name: 'app_hmac_edit', methods: ['GET', 'POST'], requirements: ['id' => '[0-9a-fA-F-]{36}'])]
    public function edit(
        Request $request,
        HmacConfiguration $hmacConfiguration,
        HmacConfigurationManager $hmacConfigurationManager,
    ): Response {
        $form = $this->createForm(HmacConfigurationType::class, $hmacConfiguration, [
            'include_endpoint' => false,
            'require_secret' => false,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $hmacConfigurationManager->update(
                $hmacConfiguration,
                (string) $form->get('secret')->getData(),
                new \DateTimeImmutable(),
            );

            $this->addFlash(
                'success',
                sprintf('La configuration HMAC « %s » a été mise à jour.', $hmacConfiguration->getName()),
            );

            return $this->redirectToRoute(
                'app_hmac_index',
                $this->endpointParameters($hmacConfiguration->getEndpoint()),
                Response::HTTP_SEE_OTHER,
            );
        }

        return $this->render('hmac/edit.html.twig', [
            'form' => $form,
            'configuration' => $hmacConfiguration,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_hmac_delete', methods: ['POST'], requirements: ['id' => '[0-9a-fA-F-]{36}'])]
    public function delete(
        Request $request,
        HmacConfiguration $hmacConfiguration,
        HmacConfigurationRepository $hmacConfigurationRepository,
    ): Response {
        if (!$this->isCsrfTokenValid('delete_hmac'.$hmacConfiguration->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $endpoint = $hmacConfiguration->getEndpoint();
        $name = $hmacConfiguration->getName();

        $hmacConfigurationRepository->remove($hmacConfiguration, true);

        $this->addFlash('success', sprintf('La configuration HMAC « %s » a été supprimée.', $name));

        return $this->redirectToRoute(
            'app_hmac_index',
            $this->endpointParameters($endpoint),
            Response::HTTP_SEE_OTHER,
        );
    }

    private function resolveEndpointFilter(Request $request, EndpointRepository $endpointRepository): ?Endpoint
    {
        $endpointId = trim($request->query->getString('endpoint'));

        if ('' === $endpointId) {
            return null;
        }

        if (!Uuid::isValid($endpointId)) {
            throw $this->createNotFoundException('L’endpoint demandé n’existe pas.');
        }

        $endpoint = $endpointRepository->find(Uuid::fromString($endpointId));

        if (null === $endpoint) {
            throw $this->createNotFoundException('L’endpoint demandé n’existe pas.');
        }

        return $endpoint;
    }

    /**
     * @return array<string, string>
     */
    private function endpointParameters(?Endpoint $endpoint): array
    {
        return null !== $endpoint
            ? ['endpoint' => (string) $endpoint->getId()]
            : [];
    }
}
