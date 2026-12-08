<?php

namespace App\Controller;

use App\Entity\Endpoint;
use App\Enum\EndpointLifetimeEnum;
use App\Enum\EndpointStatusEnum;
use App\Form\QuickEndpointType;
use App\Repository\EndpointRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET', 'POST'])]
    public function __invoke(
        Request $request,
        EntityManagerInterface $entityManager,
        EndpointRepository $endpointRepository,
    ): Response {
        $endpoint = new Endpoint();
        $form = $this->createForm(QuickEndpointType::class, $endpoint);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var EndpointLifetimeEnum $lifetime */
            $lifetime = $form->get('lifetime')->getData();
            $now = new \DateTimeImmutable();

            $endpoint
                ->setCreatedAt($now)
                ->setExpiresAt($lifetime->expiresAt($now))
                ->setStatus(EndpointStatusEnum::ACTIVE);

            $entityManager->persist($endpoint);
            $entityManager->flush();

            return $this->redirectToRoute('app_home', [
                'created' => $endpoint->getId(),
            ], Response::HTTP_SEE_OTHER);
        }

        $createdEndpoint = null;
        $createdId = $request->query->getString('created');

        if (Uuid::isValid($createdId)) {
            $createdEndpoint = $endpointRepository->find(Uuid::fromString($createdId));
        }

        return $this->render('home/index.html.twig', [
            'form' => $form,
            'createdEndpoint' => $createdEndpoint,
        ]);
    }
}
