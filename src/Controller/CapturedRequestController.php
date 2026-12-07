<?php

namespace App\Controller;

use App\Dto\ReplayData;
use App\Dto\TestRequestData;
use App\Entity\CapturedRequest;
use App\Entity\Endpoint;
use App\Form\ReplayType;
use App\Form\TestRequestType;
use App\Repository\CapturedRequestRepository;
use App\Repository\EndpointRepository;
use App\Repository\ReplayRepository;
use App\Service\CapturedRequest\CapturedRequestPresenter;
use App\Service\CapturedRequest\RawHttpInputParser;
use App\Service\CapturedRequest\ReplayService;
use App\Service\CapturedRequest\TestRequestSender;
use App\Service\CapturedRequest\WebhookCaptureService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Uid\Uuid;

#[Route('/requests')]
final class CapturedRequestController extends AbstractController
{
    /**
     * @var list<string>
     */
    private const array FILTER_METHODS = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS', 'HEAD'];

    /**
     * @var list<string>
     */
    private const array TABS = ['body', 'overview', 'headers', 'query'];

    #[Route('', name: 'app_captured_request_index', methods: ['GET'])]
    public function index(
        Request $request,
        CapturedRequestRepository $capturedRequestRepository,
        EndpointRepository $endpointRepository,
    ): Response {
        $endpointFilter = $request->query->getString('endpoint');
        $endpoint = Uuid::isValid($endpointFilter)
            ? $endpointRepository->find(Uuid::fromString($endpointFilter))
            : null;

        $list = $this->paginate($request, $capturedRequestRepository, $endpoint, 20);
        $paginationParams = $list['paginationParams'];

        if (null !== $endpoint) {
            $paginationParams['endpoint'] = (string) $endpoint->getId();
        }

        return $this->render('captured_request/index.html.twig', [
            'requests' => $list['requests'],
            'total' => $list['total'],
            'page' => $list['page'],
            'perPage' => $list['perPage'],
            'filters' => $list['filters'],
            'endpoints' => $endpointRepository->findBy([], ['createdAt' => 'DESC']),
            'filterEndpoint' => $endpoint,
            'filterEndpointId' => null !== $endpoint ? (string) $endpoint->getId() : '',
            'paginationRoute' => 'app_captured_request_index',
            'paginationRouteParams' => $paginationParams,
        ]);
    }

    #[Route('/new', name: 'app_captured_request_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EndpointRepository $endpointRepository,
        TestRequestSender $testRequestSender,
    ): Response {
        $testRequest = new TestRequestData();
        $endpointId = $request->query->getString('endpoint');

        if (Uuid::isValid($endpointId)) {
            $testRequest->endpoint = $endpointRepository->find(Uuid::fromString($endpointId));
        }

        $form = $this->createForm(TestRequestType::class, $testRequest);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (\strlen($testRequest->body) > WebhookCaptureService::MAX_BODY_BYTES) {
                $form->get('body')->addError(new FormError('Le body ne peut pas dépasser 1 Mo.'));
            } else {
                try {
                    $result = $testRequestSender->send($testRequest);

                    if (null !== $result->capturedRequest) {
                        $this->addFlash(
                            'success',
                            sprintf(
                                'La requête %s a été capturée avec le statut HTTP %d.',
                                $result->capturedRequest->getIdentifier(),
                                $result->statusCode,
                            ),
                        );

                        return $this->redirectToRoute('app_captured_request_show', [
                            'id' => $result->capturedRequest->getId(),
                        ], Response::HTTP_SEE_OTHER);
                    }

                    $this->addFlash('error', $this->getTestRequestErrorMessage($result->statusCode));

                    return $this->redirectToRoute('app_captured_request_new', $this->getEndpointQueryParameters($testRequest), Response::HTTP_SEE_OTHER);
                } catch (\InvalidArgumentException $exception) {
                    $form->get('headers')->addError(new FormError($exception->getMessage()));
                } catch (\Throwable $exception) {
                    $form->addError(new FormError('La requête de test n’a pas pu être envoyée : '.$exception->getMessage()));
                }
            }
        }

        return $this->render('captured_request/new.html.twig', [
            'form' => $form,
            'hasEndpoints' => 0 < $endpointRepository->count([]),
        ]);
    }

    #[Route('/{id}/edit', name: 'app_captured_request_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(
        Request $request,
        CapturedRequest $capturedRequest,
        ReplayService $replayService,
        RawHttpInputParser $inputParser,
    ): Response {
        $endpoint = $capturedRequest->getEndpoint();

        if (null === $endpoint) {
            throw $this->createNotFoundException('Cette requête n’est rattachée à aucun endpoint.');
        }

        $destinationUrl = $this->generateUrl(
            'app_webhook_receive',
            ['id' => $endpoint->getId()],
            UrlGeneratorInterface::ABSOLUTE_URL,
        );
        $initialHeaders = $inputParser->formatHeaders(
            $inputParser->filterReplayHeaders($capturedRequest->getHeader()),
        );

        $replay = new ReplayData();
        $replay->method = $capturedRequest->getMethod() ?? 'POST';
        $replay->destinationUrl = $destinationUrl;
        $replay->headers = $initialHeaders;
        $replay->body = $capturedRequest->getBody();

        $form = $this->createForm(ReplayType::class, $replay);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (\strlen($replay->body) > WebhookCaptureService::MAX_BODY_BYTES) {
                $form->get('body')->addError(new FormError('Le body ne peut pas dépasser 1 Mo.'));
            } else {
                try {
                    $savedReplay = $replayService->replay($capturedRequest, $replay);

                    if (null !== $savedReplay->getError()) {
                        $this->addFlash('error', 'Le rejeu a échoué : '.$savedReplay->getError());
                    } else {
                        $this->addFlash(
                            'success',
                            sprintf(
                                'Le rejeu a été envoyé vers %s et a reçu le statut HTTP %d.',
                                $savedReplay->getDestinationUrl(),
                                $savedReplay->getResponseStatus() ?? 0,
                            ),
                        );
                    }

                    return $this->redirectToRoute('app_captured_request_show', [
                        'id' => $capturedRequest->getId(),
                        'tab' => 'overview',
                    ], Response::HTTP_SEE_OTHER);
                } catch (\InvalidArgumentException $exception) {
                    $form->get('headers')->addError(new FormError($exception->getMessage()));
                } catch (\Throwable $exception) {
                    $form->addError(new FormError('Le rejeu n’a pas pu être enregistré : '.$exception->getMessage()));
                }
            }
        }

        return $this->render('captured_request/edit.html.twig', [
            'capturedRequest' => $capturedRequest,
            'endpoint' => $endpoint,
            'form' => $form,
            'destinationUrl' => $destinationUrl,
            'initialHeaders' => $initialHeaders,
        ]);
    }

    #[Route('/{id}', name: 'app_captured_request_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(
        Request $request,
        CapturedRequest $capturedRequest,
        CapturedRequestRepository $capturedRequestRepository,
        CapturedRequestPresenter $presenter,
        ReplayRepository $replayRepository,
    ): Response {
        $endpoint = $capturedRequest->getEndpoint();

        if (null === $endpoint) {
            throw $this->createNotFoundException('Cette requête n’est rattachée à aucun endpoint.');
        }

        $tab = $request->query->getString('tab', 'body');

        if (!in_array($tab, self::TABS, true)) {
            $tab = 'body';
        }

        $list = $this->paginate($request, $capturedRequestRepository, $endpoint, 10);
        $webhookUrl = $this->generateUrl(
            'app_webhook_receive',
            ['id' => $endpoint->getId()],
            UrlGeneratorInterface::ABSOLUTE_URL,
        );

        return $this->render('captured_request/show.html.twig', [
            'capturedRequest' => $capturedRequest,
            'endpoint' => $endpoint,
            'tab' => $tab,
            'presented' => $presenter->present($capturedRequest, $webhookUrl),
            'requests' => $list['requests'],
            'total' => $list['total'],
            'page' => $list['page'],
            'perPage' => $list['perPage'],
            'filters' => $list['filters'],
            'replays' => $replayRepository->findRecentForRequest($capturedRequest),
            'replayCount' => $capturedRequest->getReplayCount(),
            'paginationRoute' => 'app_captured_request_show',
            'paginationRouteParams' => ['id' => $capturedRequest->getId(), 'tab' => $tab] + $list['paginationParams'],
        ]);
    }

    #[Route('/{id}/delete', name: 'app_captured_request_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(
        Request $request,
        CapturedRequest $capturedRequest,
        EntityManagerInterface $entityManager,
    ): Response {
        $token = $request->getPayload()->getString('_token');

        if (!$this->isCsrfTokenValid('delete_captured_request'.$capturedRequest->getId(), $token)) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $endpoint = $capturedRequest->getEndpoint();

        $entityManager->remove($capturedRequest);
        $entityManager->flush();

        $this->addFlash('success', 'La requête a été supprimée.');

        $redirectParameters = $request->query->all();

        if ([] === $redirectParameters && null !== $endpoint) {
            $redirectParameters = ['endpoint' => (string) $endpoint->getId()];
        }

        return $this->redirectToRoute(
            'app_captured_request_index',
            $redirectParameters,
            Response::HTTP_SEE_OTHER,
        );
    }

    #[Route('/bulk-delete', name: 'app_captured_request_bulk_delete', methods: ['POST'])]
    public function bulkDelete(
        Request $request,
        CapturedRequestRepository $capturedRequestRepository,
    ): Response {
        $token = $request->getPayload()->getString('_token');

        if (!$this->isCsrfTokenValid('bulk_delete_captured_requests', $token)) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $ids = [];

        foreach ($request->getPayload()->all('ids') as $id) {
            if (!is_scalar($id)) {
                continue;
            }

            $validId = filter_var($id, \FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

            if (false !== $validId) {
                $ids[] = $validId;
            }
        }

        $deletedRequests = $capturedRequestRepository->deleteByIds(array_values(array_unique($ids)));

        $this->addFlash(
            'success',
            sprintf(
                '%d requête%s supprimée%s.',
                $deletedRequests,
                $deletedRequests > 1 ? 's' : '',
                $deletedRequests > 1 ? 's' : '',
            ),
        );

        return $this->redirectToRoute(
            'app_captured_request_index',
            $request->query->all(),
            Response::HTTP_SEE_OTHER,
        );
    }

    #[Route('/{id}/body', name: 'app_captured_request_body', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function body(CapturedRequest $capturedRequest): Response
    {
        $response = new Response($capturedRequest->getBody());
        $response->headers->set('Content-Type', 'application/octet-stream');
        $response->headers->set(
            'Content-Disposition',
            sprintf('attachment; filename="%s.bin"', $capturedRequest->getIdentifier()),
        );
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }

    /**
     * @return array{
     *     requests: CapturedRequest[],
     *     total: int,
     *     page: int,
     *     perPage: int,
     *     filters: array{q: string, method: string, date: string},
     *     paginationParams: array<string, string>
     * }
     */
    private function paginate(
        Request $request,
        CapturedRequestRepository $capturedRequestRepository,
        ?Endpoint $endpoint,
        int $perPage,
    ): array {
        $search = trim($request->query->getString('q'));
        $method = strtoupper(trim($request->query->getString('method')));
        $dateValue = trim($request->query->getString('date'));
        $date = $this->parseDate($dateValue);
        $page = max(1, $request->query->getInt('page', 1));

        if (!in_array($method, self::FILTER_METHODS, true)) {
            $method = '';
        }

        if (null === $date) {
            $dateValue = '';
        }

        $result = $capturedRequestRepository->findPaginated(
            endpoint: $endpoint,
            method: '' !== $method ? $method : null,
            search: '' !== $search ? $search : null,
            date: $date,
            limit: $perPage,
            offset: ($page - 1) * $perPage,
        );

        $filters = [
            'q' => $search,
            'method' => $method,
            'date' => $dateValue,
        ];

        return [
            'requests' => $result['items'],
            'total' => $result['total'],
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

    /**
     * @return array{endpoint?: string}
     */
    private function getEndpointQueryParameters(TestRequestData $testRequest): array
    {
        if (null === $testRequest->endpoint) {
            return [];
        }

        return ['endpoint' => (string) $testRequest->endpoint->getId()];
    }

    private function getTestRequestErrorMessage(int $statusCode): string
    {
        return match ($statusCode) {
            Response::HTTP_GONE => 'Cet endpoint est expiré ou désactivé : la requête n’a pas été capturée.',
            Response::HTTP_REQUEST_ENTITY_TOO_LARGE => 'La requête dépasse la limite de 1 Mo : elle n’a pas été capturée.',
            default => sprintf('La requête n’a pas pu être capturée (statut HTTP %d).', $statusCode),
        };
    }
}
