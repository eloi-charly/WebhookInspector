<?php

namespace App\Tests\Controller;

use App\Entity\Endpoint;
use App\Enum\EndpointAllowedMethodsEnum;
use App\Enum\EndpointStatusEnum;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class EndpointCreateTest extends WebTestCase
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

    public function testEndpointsIndexHasACreateButton(): void
    {
        $crawler = $this->client->request('GET', '/endpoint');

        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('.dashboard-header--actions a.btn-primary[href="/endpoint/new"]'));
        self::assertSelectorTextContains('.dashboard-header--actions a.btn-primary', 'Créer un endpoint');
    }

    public function testNewPageRendersTheCreationForm(): void
    {
        $crawler = $this->client->request('GET', '/endpoint/new');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Créer un endpoint');
        self::assertSelectorExists('form[name="create_endpoint"]');
        self::assertSelectorExists('input[name="create_endpoint[name]"]');
        self::assertCount(5, $crawler->filter('input[name="create_endpoint[lifetime]"]'));
        self::assertSelectorExists('select[name="create_endpoint[allowedMethods]"]');
        self::assertSelectorNotExists('.endpoint-success');
    }

    public function testCreateEndpointSetsServerSideValuesAndShowsSuccessCard(): void
    {
        $crawler = $this->client->request('GET', '/endpoint/new');

        $form = $crawler->selectButton('Générer l’URL')->form([
            'create_endpoint[name]' => 'Shopify commandes',
            'create_endpoint[lifetime]' => '1h',
            'create_endpoint[allowedMethods]' => 'POST',
        ]);
        $this->client->submit($form);

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('/endpoint/new?created=', $this->client->getRequest()->getUri());
        self::assertSelectorTextContains('.endpoint-success h2', 'Endpoint créé');
        self::assertSelectorExists('.endpoint-success [data-copy-target="#webhook-url"]');

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $endpoint = $entityManager->getRepository(Endpoint::class)->findOneBy(['name' => 'Shopify commandes']);

        self::assertInstanceOf(Endpoint::class, $endpoint);
        self::assertSame(EndpointAllowedMethodsEnum::POST, $endpoint->getAllowedMethods());
        self::assertSame(EndpointStatusEnum::ACTIVE, $endpoint->getStatus());
        self::assertNotNull($endpoint->getCreatedAt());
        self::assertNotNull($endpoint->getExpiresAt());
        self::assertEqualsWithDelta(
            (new \DateTimeImmutable('+1 hour'))->getTimestamp(),
            $endpoint->getExpiresAt()->getTimestamp(),
            5,
        );
    }

    public function testCreateEndpointWithInfiniteLifetimeHasNoExpiration(): void
    {
        $crawler = $this->client->request('GET', '/endpoint/new');

        $form = $crawler->selectButton('Générer l’URL')->form([
            'create_endpoint[name]' => 'Endpoint permanent',
            'create_endpoint[lifetime]' => 'infinite',
            'create_endpoint[allowedMethods]' => 'POST',
        ]);
        $this->client->submit($form);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.endpoint-success', 'Jamais');

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $endpoint = $entityManager->getRepository(Endpoint::class)->findOneBy(['name' => 'Endpoint permanent']);

        self::assertInstanceOf(Endpoint::class, $endpoint);
        self::assertNull($endpoint->getExpiresAt());

        $this->client->request('POST', '/webhooks/'.$endpoint->getId());
        self::assertResponseIsSuccessful();
    }

    public function testEditPageRendersTheSharedEndpointFields(): void
    {
        $endpoint = $this->createEndpoint(EndpointAllowedMethodsEnum::GET);

        $this->client->request('GET', '/endpoint/'.$endpoint->getId().'/edit');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('input[name="endpoint[name]"]');
        self::assertSelectorExists('select[name="endpoint[allowedMethods]"]');
    }

    public function testShowPageDisplaysTheEndpointDetailsAndActions(): void
    {
        $endpoint = $this->createEndpoint(EndpointAllowedMethodsEnum::GET);

        $crawler = $this->client->request('GET', '/endpoint/'.$endpoint->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Test endpoint');
        self::assertSelectorTextContains('.status-badge', 'Actif');
        self::assertSelectorTextContains('.endpoint-policy', 'GET');
        self::assertSelectorTextContains('#webhook-curl', 'curl -X GET');
        self::assertSelectorExists('.endpoint-page-actions a[href="/endpoint/'.$endpoint->getId().'/edit"]');
        self::assertSelectorExists('.endpoint-page-actions form[action$="/toggle"]');
        self::assertSelectorTextContains('.endpoint-page-actions', 'Supprimer');
        self::assertCount(2, $crawler->filter('[data-copy-target]'));
        self::assertSelectorExists('#webhook-curl');
    }

    public function testShowPageMarksAnExpiredEndpointAndHidesTheToggleAction(): void
    {
        $endpoint = $this->createEndpoint(expiresAt: new \DateTimeImmutable('-1 minute'));

        $this->client->request('GET', '/endpoint/'.$endpoint->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.status-badge', 'Expiré');
        self::assertSelectorNotExists('.endpoint-page-actions form[action$="/toggle"]');
    }

    public function testEditUpdatesTheEndpointAndRedirectsToShow(): void
    {
        $endpoint = $this->createEndpoint();

        $crawler = $this->client->request('GET', '/endpoint/'.$endpoint->getId().'/edit');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Modifier l’endpoint');

        $form = $crawler->selectButton('Enregistrer')->form([
            'endpoint[name]' => 'Nouveau nom',
            'endpoint[allowedMethods]' => 'GET',
        ]);
        $this->client->submit($form);

        self::assertResponseIsSuccessful();
        self::assertStringEndsWith('/endpoint/'.$endpoint->getId(), $this->client->getRequest()->getUri());
        self::assertSelectorTextContains('h1', 'Nouveau nom');

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->clear();

        $updatedEndpoint = $entityManager->find(Endpoint::class, $endpoint->getId());
        self::assertInstanceOf(Endpoint::class, $updatedEndpoint);
        self::assertSame('Nouveau nom', $updatedEndpoint->getName());
        self::assertSame(EndpointAllowedMethodsEnum::GET, $updatedEndpoint->getAllowedMethods());
    }

    public function testEndpointCanBeDisabledAndReactivated(): void
    {
        $endpoint = $this->createEndpoint();

        $crawler = $this->client->request('GET', '/endpoint/'.$endpoint->getId());
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.status-badge', 'Actif');
        self::assertSelectorTextContains('.endpoint-page-actions', 'Désactiver');

        $this->client->submit($crawler->filter('.endpoint-page-actions form[action$="/toggle"]')->form());
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.status-badge', 'Désactivé');
        self::assertSelectorTextContains('.endpoint-page-actions', 'Réactiver');

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->clear();
        $disabledEndpoint = $entityManager->find(Endpoint::class, $endpoint->getId());
        self::assertInstanceOf(Endpoint::class, $disabledEndpoint);
        self::assertSame(EndpointStatusEnum::DISABLED, $disabledEndpoint->getStatus());

        $this->client->request('POST', '/webhooks/'.$endpoint->getId());
        self::assertResponseStatusCodeSame(410);

        $crawler = $this->client->request('GET', '/endpoint/'.$endpoint->getId());
        $this->client->submit($crawler->filter('.endpoint-page-actions form[action$="/toggle"]')->form());
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.status-badge', 'Actif');

        $entityManager->clear();
        $activeEndpoint = $entityManager->find(Endpoint::class, $endpoint->getId());
        self::assertInstanceOf(Endpoint::class, $activeEndpoint);
        self::assertSame(EndpointStatusEnum::ACTIVE, $activeEndpoint->getStatus());
    }

    public function testWebhookRouteAcceptsAnAllowedRequest(): void
    {
        $endpoint = $this->createEndpoint();

        $this->client->request('POST', '/webhooks/'.$endpoint->getId(), [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], '{"event":"test"}');

        self::assertResponseIsSuccessful();
        self::assertJsonStringEqualsJsonString(
            '{"status":"received"}',
            (string) $this->client->getResponse()->getContent(),
        );
    }

    public function testWebhookRouteRejectsADisallowedMethod(): void
    {
        $endpoint = $this->createEndpoint(EndpointAllowedMethodsEnum::POST);

        $this->client->request('GET', '/webhooks/'.$endpoint->getId());

        self::assertResponseStatusCodeSame(405);
        self::assertSame('POST', $this->client->getResponse()->headers->get('Allow'));
    }

    public function testWebhookRouteRejectsAnExpiredEndpoint(): void
    {
        $endpoint = $this->createEndpoint(expiresAt: new \DateTimeImmutable('-1 minute'));

        $this->client->request('POST', '/webhooks/'.$endpoint->getId());

        self::assertResponseStatusCodeSame(410);
    }

    private function createEndpoint(
        EndpointAllowedMethodsEnum $allowedMethods = EndpointAllowedMethodsEnum::ALL,
        ?\DateTimeImmutable $expiresAt = null,
    ): Endpoint {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $endpoint = (new Endpoint())
            ->setName('Test endpoint')
            ->setAllowedMethods($allowedMethods)
            ->setCreatedAt(new \DateTimeImmutable('-1 minute'))
            ->setExpiresAt($expiresAt ?? new \DateTimeImmutable('+1 hour'))
            ->setStatus(EndpointStatusEnum::ACTIVE);

        $entityManager->persist($endpoint);
        $entityManager->flush();

        return $endpoint;
    }
}
