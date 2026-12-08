<?php

namespace App\Controller;

use App\Dto\HmacValidationData;
use App\Entity\CapturedRequest;
use App\Enum\HmacValidationStatusEnum;
use App\Form\HmacValidationType;
use App\Repository\CapturedRequestRepository;
use App\Repository\HmacConfigurationRepository;
use App\Service\Hmac\HmacValidator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

#[Route('/hmac')]
final class HmacValidationController extends AbstractController
{
    #[Route('/validate', name: 'app_hmac_validate', methods: ['GET'])]
    public function validate(
        Request $request,
        CapturedRequestRepository $capturedRequestRepository,
        HmacConfigurationRepository $hmacConfigurationRepository,
        HmacValidator $hmacValidator,
    ): Response {
        $validationData = new HmacValidationData();
        $capturedRequestId = $request->query->getString('request');

        if (Uuid::isValid($capturedRequestId)) {
            $capturedRequest = $capturedRequestRepository->find(Uuid::fromString($capturedRequestId));

            if (null === $capturedRequest) {
                throw $this->createNotFoundException('La requête demandée n’existe pas.');
            }

            $validationData->capturedRequest = $capturedRequest;
        }

        $form = $this->createForm(HmacValidationType::class, $validationData);
        $form->handleRequest($request);
        $result = null;

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var CapturedRequest $capturedRequest */
            $capturedRequest = $validationData->capturedRequest;
            $configuration = $validationData->hmacConfiguration;

            if (null === $capturedRequest->getEndpoint() || null === $configuration?->getEndpoint()
                || (string) $capturedRequest->getEndpoint()->getId() !== (string) $configuration->getEndpoint()->getId()) {
                $form->get('hmacConfiguration')->addError(new FormError(
                    'Cette configuration HMAC n’appartient pas à l’endpoint de la requête sélectionnée.',
                ));
            } else {
                $result = $hmacValidator->validate($capturedRequest, $configuration);
            }
        }

        return $this->render('hmac/validate.html.twig', [
            'form' => $form,
            'result' => $result,
            'capturedRequest' => $validationData->capturedRequest,
            'configuration' => $validationData->hmacConfiguration,
            'hasRequests' => 0 < $capturedRequestRepository->count([]),
            'hasConfigurations' => 0 < $hmacConfigurationRepository->count([]),
        ]);
    }

    #[Route('/validation-states', name: 'app_hmac_validation_states', methods: ['GET'])]
    public function validationStates(): Response
    {
        return $this->render('hmac/states.html.twig', [
            'statuses' => HmacValidationStatusEnum::cases(),
        ]);
    }
}
