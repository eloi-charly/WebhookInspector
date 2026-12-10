<?php

namespace App\Tests\Controller;

use App\Entity\CapturedRequest;
use App\Entity\Endpoint;
use App\Entity\Replay;
use App\Enum\EndpointAllowedMethodsEnum;
use App\Enum\EndpointStatusEnum;
use App\Repository\CapturedRequestRepository;
use App\Repository\ReplayRepository;
use App\Service\CapturedRequest\WebhookCaptureService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class CapturedRequestTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->createSchema($entityManager->getMetadataFactory()->getAllMetadata());
    }

    public function testWebhookRequestIsCaptured(): void
    {
        $endpoint = $this->createEndpoint();

        $this->client->request('POST', '/webhooks/'.$endpoint->getId().'?source=shopify', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_USER_AGENT' => 'Shopify-Webhooks/1.0',
            'HTTP_X_SHOPIFY_HMAC_SHA256' => 'signature-value',
            'REMOTE_ADDR' => '203.0.113.10',
        ], '{"order_id":12345}');

        self::assertResponseIsSuccessful();

        $capturedRequest = $this->getRepository()->findOneBy(['endpoint' => $endpoint]);

        self::assertInstanceOf(CapturedRequest::class, $capturedRequest);
        self::assertSame($capturedRequest->getIdentifier(), $this->client->getResponse()->headers->get('X-Request-Id'));
        self::assertSame((string) $endpoint->getId(), (string) $capturedRequest->getEndpoint()?->getId());
        self::assertSame('POST', $capturedRequest->getMethod());
        self::assertSame('/webhooks/'.$endpoint->getId(), $capturedRequest->getPath());
        self::assertSame('{"order_id":12345}', $capturedRequest->getBody());
        self::assertSame(\strlen('{"order_id":12345}'), $capturedRequest->getBodySize());
        self::assertSame('application/json', $capturedRequest->getContentType());
        self::assertSame(200, $capturedRequest->getResponseStatus());
        self::assertSame('203.0.113.10', $capturedRequest->getIpAddress());
        self::assertSame('Shopify-Webhooks/1.0', $capturedRequest->getUserAgent());
        self::assertSame(['source' => 'shopify'], $capturedRequest->getQueryParameters());
        self::assertArrayHasKey('x-shopify-hmac-sha256', $capturedRequest->getHeader());
        self::assertNotNull($capturedRequest->getReceivedAt());
    }

    public function testRejectedMethodAttemptIsCaptured(): void
    {
        $endpoint = $this->createEndpoint(EndpointAllowedMethodsEnum::POST);

        $this->client->request('GET', '/webhooks/'.$endpoint->getId());

        self::assertResponseStatusCodeSame(405);
        self::assertSame('POST', $this->client->getResponse()->headers->get('Allow'));

        $capturedRequest = $this->getRepository()->findOneBy(['endpoint' => $endpoint]);

        self::assertInstanceOf(CapturedRequest::class, $capturedRequest);
        self::assertSame('GET', $capturedRequest->getMethod());
        self::assertSame(405, $capturedRequest->getResponseStatus());
    }

    public function testOversizedPayloadIsRejectedAndNotCaptured(): void
    {
        $endpoint = $this->createEndpoint();
        $body = str_repeat('a', WebhookCaptureService::MAX_BODY_BYTES + 1);

        $this->client->request('POST', '/webhooks/'.$endpoint->getId(), [], [], [
            'CONTENT_TYPE' => 'text/plain',
        ], $body);

        self::assertResponseStatusCodeSame(413);
        self::assertSame(0, $this->getRepository()->countAll());
    }

    public function testExpiredEndpointDoesNotCaptureRequests(): void
    {
        $endpoint = $this->createEndpoint(expiresAt: new \DateTimeImmutable('-1 minute'));

        $this->client->request('POST', '/webhooks/'.$endpoint->getId());

        self::assertResponseStatusCodeSame(410);
        self::assertSame(0, $this->getRepository()->countAll());
    }

    public function testRequestsIndexListsAndFiltersRequests(): void
    {
        $endpoint = $this->createEndpoint();
        $firstRequest = $this->createCapturedRequest($endpoint, 'POST', '2026-12-06 10:00');
        $secondRequest = $this->createCapturedRequest($endpoint, 'GET', '2026-12-07 10:00');
        $this->createCapturedRequest($endpoint, 'POST', '2026-12-07 11:00');

        $crawler = $this->client->request('GET', '/requests?method=POST');

        self::assertResponseIsSuccessful();
        self::assertSame(2, $crawler->filter('.request-row')->count());
        self::assertSelectorTextContains('.request-list-panel', 'Shopify commandes');

        $crawler = $this->client->request('GET', '/requests?q='.$secondRequest->getIdentifier());

        self::assertResponseIsSuccessful();
        self::assertSame(1, $crawler->filter('.request-row')->count());
        self::assertSelectorTextContains('.request-row', $secondRequest->getIdentifier());

        $crawler = $this->client->request('GET', '/requests?date=2026-12-06');

        self::assertResponseIsSuccessful();
        self::assertSame(1, $crawler->filter('.request-row')->count());
        self::assertSelectorTextContains('.request-row', $firstRequest->getIdentifier());

        $this->client->request('GET', '/requests?method=GET');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.request-row', 'GET');
    }

    public function testRequestsIndexCanBeFilteredByEndpoint(): void
    {
        $endpoint = $this->createEndpoint();
        $otherEndpoint = $this->createEndpoint();
        $this->createCapturedRequest($endpoint, 'POST', '2026-12-07 10:00');
        $otherRequest = $this->createCapturedRequest($otherEndpoint, 'POST', '2026-12-07 11:00');

        $crawler = $this->client->request('GET', '/requests?endpoint='.$otherEndpoint->getId());

        self::assertResponseIsSuccessful();
        self::assertSame(1, $crawler->filter('.request-row')->count());
        self::assertSelectorTextContains('.request-row', $otherRequest->getIdentifier());
        self::assertSelectorExists('option[value="'.$otherEndpoint->getId().'"][selected]');
    }

    public function testTestRequestFormCapturesARequest(): void
    {
        $endpoint = $this->createEndpoint();

        $crawler = $this->client->request('GET', '/requests/new');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Nouvelle requête de test');

        $form = $crawler->selectButton('Envoyer et capturer')->form([
            'test_request[method]' => 'POST',
            'test_request[endpoint]' => (string) $endpoint->getId(),
            'test_request[queryParameters]' => 'source=test&page=1',
            'test_request[headers]' => "Content-Type: application/json\nX-Event: order.created",
            'test_request[body]' => '{"order_id":12345}',
        ]);

        $this->client->submit($form);

        self::assertResponseStatusCodeSame(303);

        $location = $this->client->getResponse()->headers->get('Location');
        self::assertNotNull($location);
        self::assertStringStartsWith('/requests/', $location);

        $capturedRequest = $this->getRepository()->findOneBy(['endpoint' => $endpoint]);

        self::assertInstanceOf(CapturedRequest::class, $capturedRequest);
        self::assertSame('POST', $capturedRequest->getMethod());
        self::assertSame('{"order_id":12345}', $capturedRequest->getBody());
        self::assertSame(['source' => 'test', 'page' => '1'], $capturedRequest->getQueryParameters());
        self::assertSame(['order.created'], $capturedRequest->getHeader()['x-event'] ?? null);
        self::assertSame(200, $capturedRequest->getResponseStatus());
        self::assertSame('127.0.0.1', $capturedRequest->getIpAddress());
        self::assertSame('Webhook Inspector (test)', $capturedRequest->getUserAgent());
    }

    public function testRequestsCanBeDeletedInBulk(): void
    {
        $endpoint = $this->createEndpoint();
        $firstRequest = $this->createCapturedRequest($endpoint, 'POST', '2026-12-07 10:00');
        $keptRequest = $this->createCapturedRequest($endpoint, 'POST', '2026-12-07 11:00');
        $lastRequest = $this->createCapturedRequest($endpoint, 'POST', '2026-12-07 12:00');

        $crawler = $this->client->request('GET', '/requests');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('form.request-bulk-form');
        self::assertSelectorExists('dialog#delete-request-dialog');
        self::assertCount(3, $crawler->filter('.request-select'));

        $token = $crawler->filter('form.request-bulk-form input[name="_token"]')->attr('value');

        $this->client->request('POST', '/requests/bulk-delete', [
            '_token' => $token,
            'ids' => [(string) $firstRequest->getId(), (string) $lastRequest->getId()],
        ]);

        self::assertResponseStatusCodeSame(303);
        self::assertNull($this->getRepository()->find($firstRequest->getId()));
        self::assertNotNull($this->getRepository()->find($keptRequest->getId()));
        self::assertNull($this->getRepository()->find($lastRequest->getId()));
    }

    public function testRequestCanBeModifiedAndReplayed(): void
    {
        $endpoint = $this->createEndpoint();
        $capturedRequest = $this->createCapturedRequest(
            $endpoint,
            'POST',
            '2026-12-07 10:00',
            '{"order_id":12345,"total":150.50}',
            ['source' => 'shopify'],
            ['content-type' => ['application/json'], 'x-event' => ['order.created']],
        );

        $mockHttpClient = new MockHttpClient(new MockResponse('{"replayed":true}', [
            'http_code' => 201,
            'response_headers' => ['content-type' => 'application/json', 'x-replayed' => 'yes'],
        ]));
        static::getContainer()->set('replay.http_client', $mockHttpClient);

        $crawler = $this->client->request('GET', '/replays/new?request='.$capturedRequest->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Nouveau rejeu');
        self::assertSelectorTextContains('.request-form', 'order_id');

        $form = $crawler->selectButton('Envoyer le rejeu')->form([
            'replay[method]' => 'POST',
            'replay[destinationUrl]' => 'https://example.test/hooks/orders',
            'replay[headers]' => "Content-Type: application/json\nX-Event: order.updated",
            'replay[body]' => '{"order_id":12345,"total":200,"currency":"EUR"}',
        ]);

        $this->client->submit($form);

        self::assertResponseStatusCodeSame(303);
        self::assertMatchesRegularExpression('#^/replays/[0-9a-fA-F-]{36}$#', (string) $this->client->getResponse()->headers->get('Location'));

        $replay = static::getContainer()->get(ReplayRepository::class)->findOneBy([]);

        self::assertInstanceOf(Replay::class, $replay);
        self::assertMatchesRegularExpression('/^rep_[0-9a-fA-F-]{36}$/', $replay->getIdentifier());
        self::assertSame((string) $capturedRequest->getId(), (string) $replay->getCapturedRequest()?->getId());
        self::assertSame('POST', $replay->getMethod());
        self::assertSame('https://example.test/hooks/orders', $replay->getDestinationUrl());
        self::assertSame('{"order_id":12345,"total":200,"currency":"EUR"}', $replay->getBody());
        self::assertSame(201, $replay->getResponseStatus());
        self::assertSame('{"replayed":true}', $replay->getResponseBody());
        self::assertSame(['yes'], $replay->getResponseHeaders()['x-replayed'] ?? null);
        self::assertNotNull($replay->getDurationMs());
        self::assertNull($replay->getError());
        self::assertSame('{"order_id":12345,"total":150.50}', $capturedRequest->getBody());

        $this->client->request('GET', '/replays/'.$replay->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Détail du rejeu');
        self::assertSelectorTextContains('.replay-detail-grid', 'Requête envoyée');
        self::assertSelectorTextContains('.replay-detail-grid', 'Réponse reçue');
        self::assertSelectorTextContains('.replay-detail-grid', '"replayed": true');

        $this->client->request('GET', '/requests/'.$capturedRequest->getId().'?tab=overview');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.replay-history', 'https://example.test/hooks/orders');
        self::assertSelectorTextContains('.replay-history', '201');
    }

    public function testLegacyEditRouteRedirectsToReplayCreation(): void
    {
        $endpoint = $this->createEndpoint();
        $capturedRequest = $this->createCapturedRequest($endpoint, 'POST', '2026-12-07 10:00');

        $this->client->request('GET', '/requests/'.$capturedRequest->getId().'/edit');

        self::assertResponseStatusCodeSame(303);
        self::assertSame(
            '/replays/new?request='.$capturedRequest->getId(),
            $this->client->getResponse()->headers->get('Location'),
        );
    }

    public function testReplayRequiresAValidDestinationUrl(): void
    {
        $endpoint = $this->createEndpoint();
        $capturedRequest = $this->createCapturedRequest($endpoint, 'POST', '2026-12-07 10:00', '{"event":"test"}');

        $crawler = $this->client->request('GET', '/replays/new?request='.$capturedRequest->getId());
        $form = $crawler->selectButton('Envoyer le rejeu')->form([
            'replay[method]' => 'POST',
            'replay[destinationUrl]' => 'pas-une-url',
            'replay[headers]' => 'Content-Type: application/json',
            'replay[body]' => '{"event":"updated"}',
        ]);

        $this->client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.request-form', 'pas valide');
        self::assertSame(0, static::getContainer()->get(ReplayRepository::class)->count([]));
    }

    public function testReplayWithEmptyDestinationUrlShowsValidationErrorInsteadOf500(): void
    {
        $endpoint = $this->createEndpoint();
        $capturedRequest = $this->createCapturedRequest($endpoint, 'POST', '2026-12-07 10:00', '{"event":"test"}');

        $crawler = $this->client->request('GET', '/replays/new?request='.$capturedRequest->getId());
        $form = $crawler->selectButton('Envoyer le rejeu')->form([
            'replay[method]' => 'POST',
            'replay[destinationUrl]' => '',
            'replay[headers]' => 'Content-Type: application/json',
            'replay[body]' => '{"event":"updated"}',
        ]);

        $this->client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.request-form', 'Indiquez l’URL de destination.');
        self::assertSame(0, static::getContainer()->get(ReplayRepository::class)->count([]));
    }

    public function testShowPageDisplaysInspectionTabs(): void
    {
        $endpoint = $this->createEndpoint();
        $capturedRequest = $this->createCapturedRequest(
            $endpoint,
            'POST',
            '2026-12-07 10:00',
            '{"order_id":12345,"total":150.50,"currency":"EUR"}',
            ['source' => 'shopify'],
            ['authorization' => ['Bearer super-secret'], 'content-type' => ['application/json']],
        );

        $crawler = $this->client->request('GET', '/requests/'.$capturedRequest->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', $capturedRequest->getIdentifier());
        self::assertSelectorTextContains('.request-tab-panel pre', '"order_id": 12345');
        self::assertSelectorTextContains('.request-tab-panel pre', '"currency": "EUR"');
        self::assertSelectorTextContains('.request-list-item', 'POST');

        $crawler = $this->client->request('GET', '/requests/'.$capturedRequest->getId().'?tab=overview');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.request-meta-grid', '203.0.113.10');
        self::assertSelectorTextContains('.request-meta-grid', 'PHPUnit');
        self::assertSelectorTextContains('.request-meta-grid', '/webhooks/'.$endpoint->getId());

        $crawler = $this->client->request('GET', '/requests/'.$capturedRequest->getId().'?tab=headers');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.request-key-value-table', 'authorization');
        self::assertSelectorTextContains('.request-key-value-table', '••••••••');
        self::assertSelectorTextContains('.request-key-value-table', 'masqué');

        $crawler = $this->client->request('GET', '/requests/'.$capturedRequest->getId().'?tab=query');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.request-key-value-table', 'source');
        self::assertSelectorTextContains('.request-key-value-table', 'shopify');
    }

    public function testRequestCanBeDeleted(): void
    {
        $endpoint = $this->createEndpoint();
        $capturedRequest = $this->createCapturedRequest($endpoint, 'POST', '2026-12-07 10:00');

        $crawler = $this->client->request('GET', '/requests/'.$capturedRequest->getId());

        self::assertResponseIsSuccessful();
        $this->client->submit($crawler->filter('form.request-delete-form')->form());

        self::assertResponseStatusCodeSame(303);
        self::assertSame(0, $this->getRepository()->countAll());
    }

    public function testRequestBodyCanBeDownloaded(): void
    {
        $endpoint = $this->createEndpoint();
        $capturedRequest = $this->createCapturedRequest(
            $endpoint,
            'POST',
            '2026-12-07 10:00',
            "\x00\x01binary-content",
            contentType: 'application/octet-stream',
        );

        $this->client->request('GET', '/requests/'.$capturedRequest->getId().'/body');

        self::assertResponseIsSuccessful();
        self::assertSame("\x00\x01binary-content", $this->client->getResponse()->getContent());
        self::assertSame(
            sprintf('attachment; filename="%s.bin"', $capturedRequest->getIdentifier()),
            $this->client->getResponse()->headers->get('Content-Disposition'),
        );
    }

    public function testEndpointHistoryShowsRequestsAndCanBeCleared(): void
    {
        $endpoint = $this->createEndpoint();
        $capturedRequest = $this->createCapturedRequest($endpoint, 'POST', '2026-12-07 10:00');

        $crawler = $this->client->request('GET', '/endpoint/'.$endpoint->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.endpoint-history', $capturedRequest->getIdentifier());
        self::assertSelectorExists('.endpoint-history a[href="/requests/'.$capturedRequest->getId().'"]');

        $this->client->submit($crawler->filter('.endpoint-history form[action$="/requests/clear"]')->form());

        self::assertResponseStatusCodeSame(303);
        self::assertSame(0, $this->getRepository()->countAll());
    }

    private function createEndpoint(
        EndpointAllowedMethodsEnum $allowedMethods = EndpointAllowedMethodsEnum::ALL,
        ?\DateTimeImmutable $expiresAt = null,
    ): Endpoint {
        $endpoint = (new Endpoint())
            ->setName('Shopify commandes')
            ->setAllowedMethods($allowedMethods)
            ->setCreatedAt(new \DateTimeImmutable('-1 minute'))
            ->setExpiresAt($expiresAt ?? new \DateTimeImmutable('+1 hour'))
            ->setStatus(EndpointStatusEnum::ACTIVE);

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($endpoint);
        $entityManager->flush();

        return $endpoint;
    }

    /**
     * @param array<string, mixed>              $queryParameters
     * @param array<string, array<int, string>> $headers
     */
    private function createCapturedRequest(
        Endpoint $endpoint,
        string $method,
        string $receivedAt,
        string $body = '',
        array $queryParameters = [],
        array $headers = [],
        string $contentType = 'application/json',
    ): CapturedRequest {
        $capturedRequest = (new CapturedRequest())
            ->setEndpoint($endpoint)
            ->setMethod($method)
            ->setPath('/webhooks/'.$endpoint->getId())
            ->setHeader($headers)
            ->setQueryParameters($queryParameters)
            ->setIpAddress('203.0.113.10')
            ->setUserAgent('PHPUnit')
            ->setBody($body)
            ->setContentType($contentType)
            ->setBodySize(\strlen($body))
            ->setResponseStatus(200)
            ->setReceivedAt(new \DateTimeImmutable($receivedAt));

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($capturedRequest);
        $entityManager->flush();

        return $capturedRequest;
    }

    private function getRepository(): CapturedRequestRepository
    {
        return static::getContainer()->get(CapturedRequestRepository::class);
    }
}
