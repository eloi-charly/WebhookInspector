<?php

namespace App\Tests\Controller;

use App\Entity\CapturedRequest;
use App\Entity\Endpoint;
use App\Enum\EndpointAllowedMethodsEnum;
use App\Enum\EndpointStatusEnum;
use App\Repository\CapturedRequestRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;

final class EndpointFeaturesTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->client->followRedirects(true);

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->createSchema($entityManager->getMetadataFactory()->getAllMetadata());
    }

    public function testIndexShowsAnEmptyStateWhenNoEndpointExists(): void
    {
        $this->client->request('GET', '/endpoint');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.endpoints-panel', 'Aucun endpoint pour le moment.');
    }

    public function testIndexListsEndpointsWithTheirStatusAndRequestCount(): void
    {
        $activeEndpoint = $this->createEndpoint(name: 'Alpha');
        $disabledEndpoint = $this->createEndpoint(name: 'Beta', status: EndpointStatusEnum::DISABLED);

        $this->client->request('POST', '/webhooks/'.$activeEndpoint->getId(), [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], '{"event":"test"}');
        self::assertResponseIsSuccessful();

        $crawler = $this->client->request('GET', '/endpoint');

        self::assertResponseIsSuccessful();
        self::assertCount(2, $crawler->filter('.endpoints-panel tbody tr'));
        self::assertSelectorTextContains('.endpoints-panel', 'Alpha');
        self::assertSelectorTextContains('.endpoints-panel', 'Beta');
        self::assertSelectorTextContains('.endpoints-panel', 'Actif');
        self::assertSelectorTextContains('.endpoints-panel', 'Désactivé');
        self::assertSelectorTextContains('a[href="/requests?endpoint='.$activeEndpoint->getId().'"]', '1');
        self::assertSelectorTextContains('a[href="/requests?endpoint='.$disabledEndpoint->getId().'"]', '0');
    }

    public function testCreateWithABlankNameIsRejectedAndNothingIsPersisted(): void
    {
        $this->submitCreateForm('', '24h');

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorNotExists('.endpoint-success');
        self::assertStringNotContainsString('created=', $this->client->getRequest()->getUri());
        self::assertSame(0, $this->getEntityManager()->getRepository(Endpoint::class)->count([]));
    }

    public function testCreateWithATooLongNameIsRejectedAndNothingIsPersisted(): void
    {
        $this->submitCreateForm(str_repeat('a', 256), '24h');

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorNotExists('.endpoint-success');
        self::assertSame(0, $this->getEntityManager()->getRepository(Endpoint::class)->count([]));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function lifetimeProvider(): iterable
    {
        yield '24 heures' => ['24h', '+1 day'];
        yield '7 jours' => ['7d', '+7 days'];
        yield '30 jours' => ['30d', '+30 days'];
    }

    #[DataProvider('lifetimeProvider')]
    public function testCreateWithALifetimeSetsTheExpiration(string $lifetime, string $expectedExpiration): void
    {
        $this->submitCreateForm('Endpoint '.$lifetime, $lifetime);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.endpoint-success h2', 'Endpoint créé');

        $this->getEntityManager()->clear();
        $endpoint = $this->getEntityManager()->getRepository(Endpoint::class)
            ->findOneBy(['name' => 'Endpoint '.$lifetime]);

        self::assertInstanceOf(Endpoint::class, $endpoint);
        self::assertNotNull($endpoint->getExpiresAt());
        self::assertEqualsWithDelta(
            (new \DateTimeImmutable($expectedExpiration))->getTimestamp(),
            $endpoint->getExpiresAt()->getTimestamp(),
            5,
        );
    }

    public function testEditWithABlankNameIsRejectedAndLeavesTheEndpointUnchanged(): void
    {
        $endpoint = $this->createEndpoint();

        $crawler = $this->client->request('GET', '/endpoint/'.$endpoint->getId().'/edit');
        $form = $crawler->selectButton('Enregistrer')->form([
            'endpoint[name]' => '',
            'endpoint[allowedMethods]' => 'GET',
        ]);
        $this->client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertStringEndsWith('/endpoint/'.$endpoint->getId().'/edit', $this->client->getRequest()->getUri());

        $this->getEntityManager()->clear();
        $reloadedEndpoint = $this->getEntityManager()->find(Endpoint::class, $endpoint->getId());

        self::assertInstanceOf(Endpoint::class, $reloadedEndpoint);
        self::assertSame('Test endpoint', $reloadedEndpoint->getName());
        self::assertSame(EndpointAllowedMethodsEnum::ALL, $reloadedEndpoint->getAllowedMethods());
    }

    public function testDeleteViaTheShowPageFormRemovesTheEndpointAndItsCapturedRequests(): void
    {
        $endpoint = $this->createEndpoint();
        $otherEndpoint = $this->createEndpoint(name: 'Autre endpoint');

        $this->client->request('POST', '/webhooks/'.$endpoint->getId(), [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], '{"event":"test"}');
        self::assertResponseIsSuccessful();
        self::assertSame(1, $this->getCapturedRequestRepository()->countByEndpoint($endpoint));

        $crawler = $this->client->request('GET', '/endpoint/'.$endpoint->getId());
        $this->client->submit($crawler->filter('.endpoint-page-actions form[action$="/endpoint/'.$endpoint->getId().'"]')->form());

        self::assertResponseIsSuccessful();
        self::assertStringEndsWith('/endpoint', $this->client->getRequest()->getUri());

        $this->getEntityManager()->clear();
        self::assertNull($this->getEntityManager()->find(Endpoint::class, $endpoint->getId()));
        self::assertNotNull($this->getEntityManager()->find(Endpoint::class, $otherEndpoint->getId()));
        self::assertSame(0, $this->getCapturedRequestRepository()->countAll());
    }

    public function testDeleteWithAnInvalidCsrfTokenDoesNotDeleteTheEndpoint(): void
    {
        $endpoint = $this->createEndpoint();

        $this->client->request('POST', '/endpoint/'.$endpoint->getId(), ['_token' => 'invalid']);

        $this->getEntityManager()->clear();
        self::assertNotNull($this->getEntityManager()->find(Endpoint::class, $endpoint->getId()));
    }

    public function testToggleWithAnInvalidCsrfTokenIsForbiddenAndLeavesTheStatusUnchanged(): void
    {
        $endpoint = $this->createEndpoint();

        $this->client->request('POST', '/endpoint/'.$endpoint->getId().'/toggle', ['_token' => 'invalid']);

        self::assertResponseStatusCodeSame(403);

        $this->getEntityManager()->clear();
        $reloadedEndpoint = $this->getEntityManager()->find(Endpoint::class, $endpoint->getId());
        self::assertInstanceOf(Endpoint::class, $reloadedEndpoint);
        self::assertSame(EndpointStatusEnum::ACTIVE, $reloadedEndpoint->getStatus());
    }

    public function testClearRequestsOnlyClearsThisEndpointAndShowsAFlashMessage(): void
    {
        $endpoint = $this->createEndpoint();
        $otherEndpoint = $this->createEndpoint(name: 'Autre endpoint');

        $this->client->request('POST', '/webhooks/'.$endpoint->getId());
        $this->client->request('POST', '/webhooks/'.$endpoint->getId());
        $this->client->request('POST', '/webhooks/'.$otherEndpoint->getId());
        self::assertSame(2, $this->getCapturedRequestRepository()->countByEndpoint($endpoint));

        $crawler = $this->client->request('GET', '/endpoint/'.$endpoint->getId());
        self::assertSelectorTextContains('.endpoint-history', '2 requêtes capturées');

        $this->client->submit($crawler->filter('.endpoint-history form[action$="/requests/clear"]')->form());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.app-flash--success', '2 requêtes supprimées.');
        self::assertSame(0, $this->getCapturedRequestRepository()->countByEndpoint($endpoint));
        self::assertSame(1, $this->getCapturedRequestRepository()->countByEndpoint($otherEndpoint));
        self::assertSelectorTextContains('.endpoint-history', 'Aucune requête capturée pour le moment.');
        self::assertSelectorNotExists('.endpoint-history form[action$="/requests/clear"]');
    }

    public function testClearRequestsWithAnInvalidCsrfTokenIsForbiddenAndKeepsTheRequests(): void
    {
        $endpoint = $this->createEndpoint();

        $this->client->request('POST', '/webhooks/'.$endpoint->getId());
        self::assertSame(1, $this->getCapturedRequestRepository()->countByEndpoint($endpoint));

        $this->client->request('POST', '/endpoint/'.$endpoint->getId().'/requests/clear', ['_token' => 'invalid']);

        self::assertResponseStatusCodeSame(403);
        self::assertSame(1, $this->getCapturedRequestRepository()->countByEndpoint($endpoint));
    }

    public function testUnknownEndpointReturns404OnShowEditAndWebhook(): void
    {
        $unknownId = Uuid::v4();

        $this->client->request('GET', '/endpoint/'.$unknownId);
        self::assertResponseStatusCodeSame(404);

        $this->client->request('GET', '/endpoint/'.$unknownId.'/edit');
        self::assertResponseStatusCodeSame(404);

        $this->client->request('POST', '/webhooks/'.$unknownId);
        self::assertResponseStatusCodeSame(404);
    }

    public function testWebhookOnADisabledEndpointReturns410AndIsNotCaptured(): void
    {
        $endpoint = $this->createEndpoint(status: EndpointStatusEnum::DISABLED);

        $this->client->request('POST', '/webhooks/'.$endpoint->getId());

        self::assertResponseStatusCodeSame(410);
        self::assertJsonStringEqualsJsonString(
            '{"error":"Cet endpoint est expiré ou désactivé."}',
            (string) $this->client->getResponse()->getContent(),
        );
        self::assertSame(0, $this->getCapturedRequestRepository()->countAll());
    }

    public function testWebhookAcceptsEveryMethodWhenTheEndpointAllowsAllMethods(): void
    {
        $endpoint = $this->createEndpoint(allowedMethods: EndpointAllowedMethodsEnum::ALL);
        $methods = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'];

        foreach ($methods as $method) {
            $this->client->request($method, '/webhooks/'.$endpoint->getId(), [], [], [
                'CONTENT_TYPE' => 'application/json',
            ], '{"event":"test"}');

            self::assertResponseIsSuccessful(\sprintf('Method %s should be accepted.', $method));
        }

        $capturedMethods = array_map(
            static fn (CapturedRequest $capturedRequest): ?string => $capturedRequest->getMethod(),
            $this->getCapturedRequestRepository()->findBy(['endpoint' => $endpoint]),
        );
        sort($capturedMethods);
        $expectedMethods = $methods;
        sort($expectedMethods);

        self::assertSame($expectedMethods, $capturedMethods);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function rawBodyProvider(): iterable
    {
        yield 'XML' => ['application/xml', '<order><id>42</id></order>'];
        yield 'formulaire' => ['application/x-www-form-urlencoded', 'id=42&status=paid'];
        yield 'texte brut' => ['text/plain', 'plain body'];
    }

    #[DataProvider('rawBodyProvider')]
    public function testWebhookPreservesTheRawBodyForNonJsonContentTypes(string $contentType, string $body): void
    {
        $endpoint = $this->createEndpoint();

        $this->client->request('POST', '/webhooks/'.$endpoint->getId(), [], [], [
            'CONTENT_TYPE' => $contentType,
        ], $body);

        self::assertResponseIsSuccessful();

        $capturedRequest = $this->getCapturedRequestRepository()->findOneBy(['endpoint' => $endpoint]);

        self::assertInstanceOf(CapturedRequest::class, $capturedRequest);
        self::assertSame($body, $capturedRequest->getBody());
        self::assertSame($contentType, $capturedRequest->getContentType());
        self::assertSame(200, $capturedRequest->getResponseStatus());
    }

    private function submitCreateForm(string $name, string $lifetime): void
    {
        $crawler = $this->client->request('GET', '/endpoint/new');

        $form = $crawler->selectButton('Générer l’URL')->form([
            'create_endpoint[name]' => $name,
            'create_endpoint[lifetime]' => $lifetime,
            'create_endpoint[allowedMethods]' => 'POST',
        ]);
        $this->client->submit($form);
    }

    private function createEndpoint(
        string $name = 'Test endpoint',
        EndpointAllowedMethodsEnum $allowedMethods = EndpointAllowedMethodsEnum::ALL,
        EndpointStatusEnum $status = EndpointStatusEnum::ACTIVE,
        ?\DateTimeImmutable $expiresAt = null,
    ): Endpoint {
        $endpoint = (new Endpoint())
            ->setName($name)
            ->setAllowedMethods($allowedMethods)
            ->setCreatedAt(new \DateTimeImmutable('-1 minute'))
            ->setExpiresAt($expiresAt ?? new \DateTimeImmutable('+1 hour'))
            ->setStatus($status);

        $this->getEntityManager()->persist($endpoint);
        $this->getEntityManager()->flush();

        return $endpoint;
    }

    private function getEntityManager(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }

    private function getCapturedRequestRepository(): CapturedRequestRepository
    {
        return static::getContainer()->get(CapturedRequestRepository::class);
    }
}
