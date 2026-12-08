<?php

namespace App\Tests\Controller;

use App\Entity\CapturedRequest;
use App\Entity\Endpoint;
use App\Entity\Replay;
use App\Enum\EndpointAllowedMethodsEnum;
use App\Enum\EndpointStatusEnum;
use App\Enum\ReplayErrorTypeEnum;
use App\Repository\ReplayRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class ReplayTest extends WebTestCase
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

    public function testIndexListsAndFiltersReplays(): void
    {
        $capturedRequest = $this->createCapturedRequest();
        $successReplay = $this->createReplay($capturedRequest, 'https://example.com/hooks/orders', 200, null, null);
        $httpErrorReplay = $this->createReplay($capturedRequest, 'https://example.com/hooks/failed', 500, null, null);
        $this->createReplay($capturedRequest, 'https://example.com/hooks/network', null, ReplayErrorTypeEnum::NETWORK, 'Impossible de joindre la destination.');
        $this->createReplay($capturedRequest, 'http://127.0.0.1:8000/test', null, ReplayErrorTypeEnum::SSRF, 'Destination bloquée.');

        $crawler = $this->client->request('GET', '/replays');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Rejeux');
        self::assertSame(4, $crawler->filter('.replay-row')->count());
        self::assertSelectorTextContains('.replay-table', $successReplay->getIdentifier());
        self::assertSelectorTextContains('.replay-table', 'https://example.com/hooks/orders');
        self::assertSelectorTextContains('.replay-table', '142 ms');

        $crawler = $this->client->request('GET', '/replays?result=success');

        self::assertResponseIsSuccessful();
        self::assertSame(1, $crawler->filter('.replay-row')->count());
        self::assertSelectorTextContains('.replay-row', 'https://example.com/hooks/orders');

        $crawler = $this->client->request('GET', '/replays?result=http_error');

        self::assertResponseIsSuccessful();
        self::assertSame(1, $crawler->filter('.replay-row')->count());
        self::assertSelectorTextContains('.replay-row', '500');

        $crawler = $this->client->request('GET', '/replays?result=failed');

        self::assertResponseIsSuccessful();
        self::assertSame(1, $crawler->filter('.replay-row')->count());
        self::assertSelectorTextContains('.replay-row', 'https://example.com/hooks/network');

        $crawler = $this->client->request('GET', '/replays?result=ssrf');

        self::assertResponseIsSuccessful();
        self::assertSame(1, $crawler->filter('.replay-row')->count());
        self::assertSelectorTextContains('.replay-row', 'Refusé (SSRF)');

        $crawler = $this->client->request('GET', '/replays?q='.$httpErrorReplay->getIdentifier());

        self::assertResponseIsSuccessful();
        self::assertSame(1, $crawler->filter('.replay-row')->count());
        self::assertSelectorTextContains('.replay-row', 'https://example.com/hooks/failed');

        $crawler = $this->client->request('GET', '/replays?request='.$capturedRequest->getId());

        self::assertResponseIsSuccessful();
        self::assertSame(4, $crawler->filter('.replay-row')->count());
        self::assertSelectorTextContains('h1', 'Rejeux');
        self::assertSelectorTextContains('.dashboard-header', $capturedRequest->getIdentifier());
    }

    public function testReplayCanBeCreatedFromTheReplayList(): void
    {
        $capturedRequest = $this->createCapturedRequest();

        $mockHttpClient = new MockHttpClient(new MockResponse('{"received":true}', [
            'http_code' => 200,
            'response_headers' => ['content-type' => 'application/json'],
        ]));
        static::getContainer()->set('replay.http_client', $mockHttpClient);

        $crawler = $this->client->request('GET', '/replays/new');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('select[name="replay[capturedRequest]"]');

        $form = $crawler->selectButton('Envoyer le rejeu')->form([
            'replay[capturedRequest]' => (string) $capturedRequest->getId(),
            'replay[method]' => 'POST',
            'replay[destinationUrl]' => 'https://example.com/hooks/orders',
            'replay[headers]' => 'Content-Type: application/json',
            'replay[body]' => '{"order_id":12345}',
        ]);

        $this->client->submit($form);

        self::assertResponseStatusCodeSame(303);

        $replay = static::getContainer()->get(ReplayRepository::class)->findOneBy([]);

        self::assertInstanceOf(Replay::class, $replay);
        self::assertSame((string) $capturedRequest->getId(), (string) $replay->getCapturedRequest()?->getId());
        self::assertSame('https://example.com/hooks/orders', $replay->getDestinationUrl());
    }

    public function testReplayCanBeEditedIntoANewReplay(): void
    {
        $capturedRequest = $this->createCapturedRequest();
        $replay = $this->createReplay($capturedRequest, 'https://example.com/hooks/orders', 201, null, null);

        $mockHttpClient = new MockHttpClient(new MockResponse('{"replayed":true}', [
            'http_code' => 202,
            'response_headers' => ['content-type' => 'application/json'],
        ]));
        static::getContainer()->set('replay.http_client', $mockHttpClient);

        $crawler = $this->client->request('GET', '/replays/'.$replay->getId().'/edit');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Modifier et rejouer');
        self::assertSelectorTextContains('.app-note', 'Le rejeu existant reste dans l’historique');

        $form = $crawler->selectButton('Enregistrer et rejouer')->form([
            'replay[method]' => 'PUT',
            'replay[destinationUrl]' => 'https://example.com/hooks/orders-v2',
            'replay[headers]' => "Content-Type: application/json\nX-Event: order.updated",
            'replay[body]' => '{"order_id":12345,"total":200}',
        ]);

        $this->client->submit($form);

        self::assertResponseStatusCodeSame(303);

        $replays = static::getContainer()->get(ReplayRepository::class)->findBy([], ['id' => 'ASC']);

        self::assertCount(2, $replays);
        self::assertSame((string) $replay->getId(), (string) $replays[0]->getId());
        self::assertSame('https://example.com/hooks/orders', $replays[0]->getDestinationUrl());
        self::assertSame('POST', $replays[0]->getMethod());
        self::assertNotSame((string) $replay->getId(), (string) $replays[1]->getId());
        self::assertSame('PUT', $replays[1]->getMethod());
        self::assertSame('https://example.com/hooks/orders-v2', $replays[1]->getDestinationUrl());
        self::assertSame('{"order_id":12345,"total":200}', $replays[1]->getBody());
        self::assertSame(202, $replays[1]->getResponseStatus());
        self::assertSame('{"replayed":true}', $replays[1]->getResponseBody());
    }

    public function testShowDisplaysReplayRequestAndResponse(): void
    {
        $capturedRequest = $this->createCapturedRequest();
        $replay = $this->createReplay($capturedRequest, 'https://example.com/hooks/orders', 201, null, null);
        $replay
            ->setHeader(['content-type' => ['application/json'], 'x-event' => ['order.created']])
            ->setBody('{"order_id":12345}')
            ->setResponseHeaders(['content-type' => ['application/json'], 'server' => ['nginx']])
            ->setResponseBody('{"received":true}')
            ->setDurationMs(142);

        static::getContainer()->get(EntityManagerInterface::class)->flush();

        $this->client->request('GET', '/replays/'.$replay->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Détail du rejeu');
        self::assertSelectorTextContains('.replay-detail-grid', 'Requête envoyée');
        self::assertSelectorTextContains('.replay-detail-grid', 'Réponse reçue');
        self::assertSelectorTextContains('.replay-detail-grid', 'x-event');
        self::assertSelectorTextContains('.replay-detail-grid', 'server');
        self::assertSelectorTextContains('.replay-detail-grid', '142 ms');
        self::assertSelectorTextContains('.replay-detail-grid', $capturedRequest->getIdentifier());
        self::assertSelectorTextContains('.replay-detail-grid', '"order_id": 12345');
        self::assertSelectorTextContains('.replay-detail-grid', '"received": true');
    }

    public function testReplayCanBeDeleted(): void
    {
        $replay = $this->createReplay($this->createCapturedRequest(), 'https://example.com/hooks/orders', 200, null, null);

        $crawler = $this->client->request('GET', '/replays');

        self::assertResponseIsSuccessful();

        $token = $crawler->filter('button[data-delete-request]')->attr('data-request-token');
        self::assertNotNull($token);

        $this->client->request('POST', '/replays/'.$replay->getId().'/delete', ['_token' => $token]);

        self::assertResponseStatusCodeSame(303);
        self::assertNull(static::getContainer()->get(ReplayRepository::class)->find($replay->getId()));
    }

    public function testDangerousDestinationIsBlockedByTheSsrfProtection(): void
    {
        $capturedRequest = $this->createCapturedRequest();

        $crawler = $this->client->request('GET', '/replays/new?request='.$capturedRequest->getId());

        $form = $crawler->selectButton('Envoyer le rejeu')->form([
            'replay[method]' => 'GET',
            'replay[destinationUrl]' => 'http://127.0.0.1:8080/internal',
            'replay[headers]' => '',
            'replay[body]' => '',
        ]);

        $this->client->submit($form);

        self::assertResponseStatusCodeSame(303);

        $replay = static::getContainer()->get(ReplayRepository::class)->findOneBy([]);

        self::assertInstanceOf(Replay::class, $replay);
        self::assertTrue($replay->isSsrfBlocked());
        self::assertSame(ReplayErrorTypeEnum::SSRF, $replay->getErrorType());
        self::assertNull($replay->getResponseStatus());
        self::assertNotNull($replay->getError());
        self::assertStringContainsString('protection SSRF', $replay->getError());

        $this->client->request('GET', '/replays/'.$replay->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.replay-error-note', 'Refusé (SSRF)');
        self::assertSelectorTextContains('.replay-error-note', 'adresses locales, privées, réservées');
    }

    public function testMetadataServiceDestinationIsBlocked(): void
    {
        $capturedRequest = $this->createCapturedRequest();

        $crawler = $this->client->request('GET', '/replays/new?request='.$capturedRequest->getId());

        $form = $crawler->selectButton('Envoyer le rejeu')->form([
            'replay[method]' => 'GET',
            'replay[destinationUrl]' => 'http://169.254.169.254/latest/meta-data/',
            'replay[headers]' => '',
            'replay[body]' => '',
        ]);

        $this->client->submit($form);

        self::assertResponseStatusCodeSame(303);

        $replay = static::getContainer()->get(ReplayRepository::class)->findOneBy([]);

        self::assertInstanceOf(Replay::class, $replay);
        self::assertTrue($replay->isSsrfBlocked());
        self::assertNull($replay->getResponseStatus());
    }

    public function testRedirectsAreNotFollowed(): void
    {
        $capturedRequest = $this->createCapturedRequest();

        $mockHttpClient = new MockHttpClient(new MockResponse('', [
            'http_code' => 302,
            'response_headers' => ['location' => 'http://127.0.0.1/internal'],
        ]));
        static::getContainer()->set('replay.http_client', $mockHttpClient);

        $crawler = $this->client->request('GET', '/replays/new?request='.$capturedRequest->getId());

        $form = $crawler->selectButton('Envoyer le rejeu')->form([
            'replay[method]' => 'GET',
            'replay[destinationUrl]' => 'https://example.com/redirect',
            'replay[headers]' => '',
            'replay[body]' => '',
        ]);

        $this->client->submit($form);

        self::assertResponseStatusCodeSame(303);
        self::assertSame(1, $mockHttpClient->getRequestsCount());

        $replay = static::getContainer()->get(ReplayRepository::class)->findOneBy([]);

        self::assertInstanceOf(Replay::class, $replay);
        self::assertSame(302, $replay->getResponseStatus());
        self::assertNull($replay->getError());
    }

    private function createEndpoint(): Endpoint
    {
        $endpoint = (new Endpoint())
            ->setName('Shopify commandes')
            ->setAllowedMethods(EndpointAllowedMethodsEnum::ALL)
            ->setCreatedAt(new \DateTimeImmutable('-1 minute'))
            ->setExpiresAt(new \DateTimeImmutable('+1 hour'))
            ->setStatus(EndpointStatusEnum::ACTIVE);

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($endpoint);
        $entityManager->flush();

        return $endpoint;
    }

    private function createCapturedRequest(): CapturedRequest
    {
        $endpoint = $this->createEndpoint();

        $capturedRequest = (new CapturedRequest())
            ->setEndpoint($endpoint)
            ->setMethod('POST')
            ->setPath('/webhooks/'.$endpoint->getId())
            ->setHeader(['content-type' => ['application/json']])
            ->setQueryParameters([])
            ->setIpAddress('203.0.113.10')
            ->setUserAgent('PHPUnit')
            ->setBody('{"order_id":12345}')
            ->setContentType('application/json')
            ->setBodySize(18)
            ->setResponseStatus(200)
            ->setReceivedAt(new \DateTimeImmutable('2026-12-07 10:00'));

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($capturedRequest);
        $entityManager->flush();

        return $capturedRequest;
    }

    private function createReplay(
        CapturedRequest $capturedRequest,
        string $destinationUrl,
        ?int $responseStatus,
        ?ReplayErrorTypeEnum $errorType,
        ?string $error,
    ): Replay {
        $replay = (new Replay())
            ->setCapturedRequest($capturedRequest)
            ->setMethod('POST')
            ->setDestinationUrl($destinationUrl)
            ->setHeader(['content-type' => ['application/json']])
            ->setBody('{"order_id":12345}')
            ->setResponseStatus($responseStatus)
            ->setResponseHeaders(null === $responseStatus ? null : ['content-type' => ['application/json']])
            ->setResponseBody(null === $responseStatus ? null : '{"received":true}')
            ->setDurationMs(null === $responseStatus ? null : 142)
            ->setErrorType($errorType)
            ->setError($error)
            ->setCreatedAt(new \DateTimeImmutable('2026-12-07 10:00'));

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($replay);
        $entityManager->flush();

        return $replay;
    }
}
