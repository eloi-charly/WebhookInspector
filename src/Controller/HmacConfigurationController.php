<?php

namespace App\Controller;

use App\Entity\Endpoint;
use App\Entity\HmacConfiguration;
use App\Form\HmacConfigurationType;
use App\Repository\EndpointRepository;
use App\Repository\HmacConfigurationRepository;
use App\Service\Hmac\HmacSecretCipher;
use Doctrine\ORM\EntityManagerInterface;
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
        EntityManagerInterface $entityManager,
        EndpointRepository $endpointRepository,
        HmacSecretCipher $secretCipher,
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
            $secret = (string) $form->get('secret')->getData();
            $now = new \DateTimeImmutable();

            $configuration
                ->setEncryptedSecret($secretCipher->encrypt($secret))
                ->setCreatedAt($now)
                ->setUpdatedAt($now);

            $entityManager->persist($configuration);
            $entityManager->flush();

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
        EntityManagerInterface $entityManager,
        HmacSecretCipher $secretCipher,
    ): Response {
        $form = $this->createForm(HmacConfigurationType::class, $hmacConfiguration, [
            'include_endpoint' => false,
            'require_secret' => false,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $secret = (string) $form->get('secret')->getData();

            if ('' !== trim($secret)) {
                $hmacConfiguration->setEncryptedSecret($secretCipher->encrypt($secret));
            }

            $hmacConfiguration->setUpdatedAt(new \DateTimeImmutable());
            $entityManager->flush();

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
        EntityManagerInterface $entityManager,
    ): Response {
        if (!$this->isCsrfTokenValid('delete_hmac'.$hmacConfiguration->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $endpoint = $hmacConfiguration->getEndpoint();
        $name = $hmacConfiguration->getName();

        $entityManager->remove($hmacConfiguration);
        $entityManager->flush();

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
