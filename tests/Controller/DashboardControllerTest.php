<?php

namespace App\Tests\Controller;

use App\Entity\CapturedRequest;
use App\Entity\Endpoint;
use App\Enum\EndpointAllowedMethodsEnum;
use App\Enum\EndpointStatusEnum;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class DashboardControllerTest extends WebTestCase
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

    public function testIndex(): void
    {
        $this->client->request('GET', '/dashboard');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.app-brand', 'Webhook Inspector');
        self::assertSelectorTextContains('nav[aria-label="Navigation principale"]', 'Tableau de bord');
        self::assertSelectorTextContains('main h1', 'Tableau de bord');
        self::assertSelectorTextContains('section[aria-labelledby="endpoints-title"]', 'Mes endpoints');
        self::assertSelectorTextContains('section[aria-labelledby="requests-title"]', 'Dernières requêtes reçues');
        self::assertSelectorExists('html[lang="fr"]');
        self::assertSelectorExists('meta[name="viewport"][content="width=device-width, initial-scale=1"]');
    }

    public function testDashboardShowsRealCapturedRequests(): void
    {
        $endpoint = $this->createEndpoint();
        $this->createCapturedRequest($endpoint, 'POST', '{"event":"order.created"}');

        $this->client->request('GET', '/dashboard');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.stats-grid .metric-card:nth-child(1) strong', '1');
        self::assertSelectorTextContains('.stats-grid .metric-card:nth-child(2) strong', '1');
        self::assertSelectorTextContains('.stats-grid .metric-card:nth-child(3) strong', '1');
        self::assertSelectorTextContains('.stats-grid .metric-card:nth-child(4) strong', '0');
        self::assertSelectorTextContains('.recent-panel', 'Shopify commandes');
        self::assertSelectorTextContains('.recent-panel', 'POST');
        self::assertSelectorTextContains('.recent-panel', '200');
    }

    public function testSidebarUsesSemanticNavigationList(): void
    {
        $crawler = $this->client->request('GET', '/dashboard');

        self::assertResponseIsSuccessful();
        self::assertCount(6, $crawler->filter('aside.app-sidebar nav[aria-label="Navigation principale"] ul.app-nav-list > li'));
        self::assertCount(0, $crawler->filter('.app-nav-list .app-nav-link--disabled[aria-disabled="true"]'));
        self::assertCount(0, $crawler->filter('.app-nav-list a[href="#"]'));
        self::assertCount(1, $crawler->filter('.app-nav-list a[href="/requests"]'));
        self::assertCount(1, $crawler->filter('.app-nav-list a[href="/replays"]'));
        self::assertCount(1, $crawler->filter('.app-nav-list a[href="/hmac"]'));
        self::assertCount(1, $crawler->filter('.app-nav-list a[href="/settings"]'));
    }

    public function testSidebarHighlightsCurrentPage(): void
    {
        $crawler = $this->client->request('GET', '/dashboard');
        $active = $crawler->filter('.app-nav-list [aria-current="page"]');
        self::assertCount(1, $active);
        self::assertSame('Tableau de bord', trim($active->text()));

        $crawler = $this->client->request('GET', '/endpoint/new');
        $active = $crawler->filter('.app-nav-list [aria-current="page"]');
        self::assertCount(1, $active);
        self::assertSame('Endpoints', trim($active->text()));

        $crawler = $this->client->request('GET', '/requests');
        $active = $crawler->filter('.app-nav-list [aria-current="page"]');
        self::assertCount(1, $active);
        self::assertSame('Requêtes', trim($active->text()));

        $crawler = $this->client->request('GET', '/replays');
        $active = $crawler->filter('.app-nav-list [aria-current="page"]');
        self::assertCount(1, $active);
        self::assertSame('Rejeux', trim($active->text()));

        $crawler = $this->client->request('GET', '/hmac');
        $active = $crawler->filter('.app-nav-list [aria-current="page"]');
        self::assertCount(1, $active);
        self::assertSame('HMAC', trim($active->text()));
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

    private function createCapturedRequest(Endpoint $endpoint, string $method, string $body): void
    {
        $capturedRequest = (new CapturedRequest())
            ->setEndpoint($endpoint)
            ->setMethod($method)
            ->setPath('/webhooks/'.$endpoint->getId())
            ->setHeader(['content-type' => ['application/json']])
            ->setQueryParameters([])
            ->setIpAddress('127.0.0.1')
            ->setUserAgent('PHPUnit')
            ->setBody($body)
            ->setContentType('application/json')
            ->setBodySize(\strlen($body))
            ->setResponseStatus(200)
            ->setReceivedAt(new \DateTimeImmutable());

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($capturedRequest);
        $entityManager->flush();
    }
}
