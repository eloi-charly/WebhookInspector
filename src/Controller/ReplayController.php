<?php

namespace App\Controller;

use App\Dto\ReplayData;
use App\Entity\CapturedRequest;
use App\Entity\Replay;
use App\Form\ReplayType;
use App\Repository\CapturedRequestRepository;
use App\Repository\ReplayRepository;
use App\Service\CapturedRequest\WebhookCaptureService;
use App\Service\Replay\ReplayDataFactory;
use App\Service\Replay\ReplayPresenter;
use App\Service\Replay\ReplayService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

#[Route('/replays')]
final class ReplayController extends AbstractController
{
    /**
     * @var list<string>
     */
    private const array METHODS = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS', 'HEAD'];

    /**
     * @var list<string>
     */
    private const array RESULTS = ['success', 'http_error', 'failed', 'ssrf'];

    #[Route('', name: 'app_replay_index', methods: ['GET'])]
    public function index(
        Request $request,
        ReplayRepository $replayRepository,
        CapturedRequestRepository $capturedRequestRepository,
    ): Response {
        $filterRequest = null;
        $requestId = $request->query->getString('request');

        if (Uuid::isValid($requestId)) {
            $filterRequest = $capturedRequestRepository->find(Uuid::fromString($requestId));

            if (null === $filterRequest) {
                throw $this->createNotFoundException('La requête source demandée n’existe pas.');
            }
        }

        $list = $this->paginate($request, $replayRepository, $filterRequest, 20);
        $paginationParams = $list['paginationParams'];

        if (null !== $filterRequest) {
            $paginationParams['request'] = (string) $filterRequest->getId();
        }

        return $this->render('replay/index.html.twig', [
            'replays' => $list['replays'],
            'total' => $list['total'],
            'page' => $list['page'],
            'perPage' => $list['perPage'],
            'filters' => $list['filters'],
            'filterRequest' => $filterRequest,
            'paginationRoute' => 'app_replay_index',
            'paginationRouteParams' => $paginationParams,
        ]);
    }

    #[Route('/new', name: 'app_replay_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        CapturedRequestRepository $capturedRequestRepository,
        ReplayDataFactory $replayDataFactory,
        ReplayService $replayService,
    ): Response {
        $source = null;
        $requestId = $request->query->getString('request');

        if (Uuid::isValid($requestId)) {
            $source = $capturedRequestRepository->find(Uuid::fromString($requestId));

            if (null === $source) {
                throw $this->createNotFoundException('La requête source demandée n’existe pas.');
            }
        }

        $replayData = null !== $source
            ? $replayDataFactory->fromCapturedRequest($source)
            : new ReplayData();

        $form = $this->createForm(ReplayType::class, $replayData, [
            'show_source' => null === $source,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $capturedRequest = $replayData->capturedRequest;

            if (null === $capturedRequest) {
                $form->get('capturedRequest')->addError(new FormError('Choisissez une requête source.'));
            } else {
                $response = $this->executeReplay($capturedRequest, $replayData, $form, $replayService);

                if (null !== $response) {
                    return $response;
                }
            }
        }

        return $this->render('replay/new.html.twig', [
            'form' => $form,
            'source' => $source,
            'hasRequests' => 0 < $capturedRequestRepository->count([]),
        ]);
    }

    #[Route('/{id}', name: 'app_replay_show', methods: ['GET'], requirements: ['id' => '[0-9a-fA-F-]{36}'])]
    public function show(Replay $replay, ReplayPresenter $replayPresenter): Response
    {
        return $this->render('replay/show.html.twig', [
            'replay' => $replay,
            'presented' => $replayPresenter->present($replay),
        ]);
    }

    #[Route('/{id}/edit', name: 'app_replay_edit', methods: ['GET', 'POST'], requirements: ['id' => '[0-9a-fA-F-]{36}'])]
    public function edit(
        Request $request,
        Replay $replay,
        ReplayDataFactory $replayDataFactory,
        ReplayService $replayService,
    ): Response {
        $capturedRequest = $replay->getCapturedRequest();

        if (null === $capturedRequest) {
            throw $this->createNotFoundException('Ce rejeu n’est rattaché à aucune requête source.');
        }

        $replayData = $replayDataFactory->fromReplay($replay);
        $form = $this->createForm(ReplayType::class, $replayData, [
            'show_source' => false,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $response = $this->executeReplay($capturedRequest, $replayData, $form, $replayService);

            if (null !== $response) {
                return $response;
            }
        }

        return $this->render('replay/edit.html.twig', [
            'replay' => $replay,
            'capturedRequest' => $capturedRequest,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_replay_delete', methods: ['POST'], requirements: ['id' => '[0-9a-fA-F-]{36}'])]
    public function delete(Request $request, Replay $replay, ReplayRepository $replayRepository): Response
    {
        if (!$this->isCsrfTokenValid('delete_replay'.$replay->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $capturedRequest = $replay->getCapturedRequest();
        $identifier = $replay->getIdentifier();
        $replayRepository->remove($replay, true);

        $this->addFlash('success', sprintf('Le rejeu %s a été supprimé.', $identifier));

        $parameters = null !== $capturedRequest
            ? ['request' => (string) $capturedRequest->getId()]
            : [];

        return $this->redirectToRoute('app_replay_index', $parameters, Response::HTTP_SEE_OTHER);
    }

    private function executeReplay(
        CapturedRequest $capturedRequest,
        ReplayData $replayData,
        FormInterface $form,
        ReplayService $replayService,
    ): ?Response {
        if (\strlen($replayData->body) > WebhookCaptureService::MAX_BODY_BYTES) {
            $form->get('body')->addError(new FormError('Le body ne peut pas dépasser 1 Mo.'));

            return null;
        }

        try {
            $replay = $replayService->replay($capturedRequest, $replayData);
        } catch (\InvalidArgumentException $exception) {
            $form->get('headers')->addError(new FormError($exception->getMessage()));

            return null;
        } catch (\Throwable $exception) {
            $form->addError(new FormError('Le rejeu n’a pas pu être enregistré : '.$exception->getMessage()));

            return null;
        }

        if (null !== $replay->getError()) {
            $this->addFlash(
                'error',
                sprintf(
                    'Le rejeu %s a échoué (%s) : %s',
                    $replay->getIdentifier(),
                    $replay->getErrorType()?->label() ?? 'Erreur',
                    $replay->getError(),
                ),
            );
        } else {
            $this->addFlash(
                'success',
                sprintf(
                    'Le rejeu %s a été envoyé vers %s et a reçu le statut HTTP %d.',
                    $replay->getIdentifier(),
                    $replay->getDestinationUrl(),
                    $replay->getResponseStatus() ?? 0,
                ),
            );
        }

        return $this->redirectToRoute('app_replay_show', [
            'id' => $replay->getId(),
        ], Response::HTTP_SEE_OTHER);
    }

    /**
     * @return array{
     *     replays: Replay[],
     *     total: int,
     *     page: int,
     *     perPage: int,
     *     filters: array{q: string, method: string, result: string, date: string},
     *     paginationParams: array<string, string>
     * }
     */
    private function paginate(
        Request $request,
        ReplayRepository $replayRepository,
        ?CapturedRequest $capturedRequest,
        int $perPage,
    ): array {
        $search = trim($request->query->getString('q'));
        $method = strtoupper(trim($request->query->getString('method')));
        $result = trim($request->query->getString('result'));
        $dateValue = trim($request->query->getString('date'));
        $date = $this->parseDate($dateValue);
        $page = max(1, $request->query->getInt('page', 1));

        if (!in_array($method, self::METHODS, true)) {
            $method = '';
        }

        if (!in_array($result, self::RESULTS, true)) {
            $result = '';
        }

        if (null === $date) {
            $dateValue = '';
        }

        $resultSet = $replayRepository->findPaginated(
            capturedRequest: $capturedRequest,
            search: '' !== $search ? $search : null,
            method: '' !== $method ? $method : null,
            result: '' !== $result ? $result : null,
            date: $date,
            limit: $perPage,
            offset: ($page - 1) * $perPage,
        );

        $filters = [
            'q' => $search,
            'method' => $method,
            'result' => $result,
            'date' => $dateValue,
        ];

        return [
            'replays' => $resultSet['items'],
            'total' => $resultSet['total'],
            'page' => $page,
            'perPage' => $perPage,
            'filters' => $filters,
            'paginationParams' => array_filter(
                $filters,
                static fn (string $value): bool => '' !== $value,
            ),
        ];
    }

    private function parseDate(string $value): ?\DateTimeImmutable
    {
        if (1 !== preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if (!$date instanceof \DateTimeImmutable) {
            return null;
        }

        $errors = \DateTimeImmutable::getLastErrors();

        if (false !== $errors && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) {
            return null;
        }

        return $date;
    }
}
