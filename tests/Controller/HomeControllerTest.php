<?php

namespace App\Tests\Controller;

use App\Entity\Endpoint;
use App\Enum\EndpointAllowedMethodsEnum;
use App\Enum\EndpointStatusEnum;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

final class HomeControllerTest extends WebTestCase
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

    public function testIndexRendersThePublicLandingPage(): void
    {
        $crawler = $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('html[lang="fr"]');
        self::assertSelectorExists('meta[name="viewport"][content="width=device-width, initial-scale=1"]');
        self::assertSelectorTextContains('h1', 'Recevez, inspectez et rejouez vos webhooks');
        self::assertSelectorTextContains('.home-hero', 'Outil open source pour développeurs');
        self::assertSelectorTextContains('header .site-logo', 'Webhook Inspector');
        self::assertSelectorExists('nav[aria-label="Principal"]');
        self::assertSelectorExists('section#fonctionnalites');
        self::assertSelectorExists('section#guides');
        self::assertSelectorExists('section#a-propos');
        self::assertSelectorTextContains('footer', 'Webhook Inspector');
        self::assertSelectorTextContains('footer', 'Conçu et développé par Randriamihaingo Herinandrianina Eloi Charly');
        self::assertSelectorNotExists('aside.app-sidebar');
    }

    public function testQuickStartFormRendersEndpointFields(): void
    {
        $crawler = $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('form[name="quick_endpoint"]');
        self::assertSelectorExists('input[name="quick_endpoint[name]"]');
        self::assertSelectorExists('select[name="quick_endpoint[lifetime]"]');
        self::assertCount(3, $crawler->filter('select[name="quick_endpoint[lifetime]"] option'));
        self::assertSelectorTextContains('select[name="quick_endpoint[lifetime]"]', '24 heures');
        self::assertSelectorTextContains('select[name="quick_endpoint[lifetime]"]', '1 heure');
        self::assertSelectorTextContains('select[name="quick_endpoint[lifetime]"]', '7 jours');
        self::assertSelectorTextContains('.quick-start button[type="submit"]', 'Générer l’URL');
    }

    public function testFeatureFiltersAreConnectedToFeatureCards(): void
    {
        $crawler = $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertCount(5, $crawler->filter('[data-feature-filter]'));
        self::assertCount(6, $crawler->filter('[data-feature-category]'));
        self::assertSelectorExists('article#securite[data-feature-category="Rejeu"]');
    }

    public function testCreatingAnEndpointFromTheHomepageShowsItsUrl(): void
    {
        $crawler = $this->client->request('GET', '/');

        $form = $crawler->selectButton('Générer l’URL')->form([
            'quick_endpoint[name]' => 'Shopify commandes',
            'quick_endpoint[lifetime]' => '7d',
        ]);
        $this->client->submit($form);

        self::assertResponseRedirects();
        $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('created=', $this->client->getRequest()->getUri());
        self::assertSelectorTextContains('.endpoint-ready h2', 'Shopify commandes');
        self::assertSelectorExists('.endpoint-ready [data-copy-target="#home-webhook-url"]');
        self::assertSelectorTextContains('.endpoint-ready', 'Expire le');

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $endpoint = $entityManager->getRepository(Endpoint::class)->findOneBy(['name' => 'Shopify commandes']);

        self::assertInstanceOf(Endpoint::class, $endpoint);
        self::assertSame(EndpointAllowedMethodsEnum::ALL, $endpoint->getAllowedMethods());
        self::assertSame(EndpointStatusEnum::ACTIVE, $endpoint->getStatus());
        self::assertNotNull($endpoint->getCreatedAt());
        self::assertNotNull($endpoint->getExpiresAt());
        self::assertEqualsWithDelta(
            (new \DateTimeImmutable('+7 days'))->getTimestamp(),
            $endpoint->getExpiresAt()->getTimestamp(),
            5,
        );
    }

    public function testCreatingAnEndpointWithoutANameShowsAValidationError(): void
    {
        $crawler = $this->client->request('GET', '/');

        $form = $crawler->selectButton('Générer l’URL')->form([
            'quick_endpoint[name]' => '',
            'quick_endpoint[lifetime]' => '24h',
        ]);
        $this->client->submit($form);

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertSelectorTextContains('.quick-start__errors', 'Donnez un nom à votre endpoint.');

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        self::assertCount(0, $entityManager->getRepository(Endpoint::class)->findAll());
    }

    public function testLegalPageIsReachableFromTheFooter(): void
    {
        $crawler = $this->client->request('GET', '/');

        self::assertCount(1, $crawler->filter('footer a[href="/legal#confidentialite"]'));
        self::assertCount(1, $crawler->filter('footer a[href="/legal#conditions"]'));

        $this->client->request('GET', '/legal');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Informations légales');
        self::assertSelectorExists('#confidentialite');
        self::assertSelectorExists('#conditions');
    }
}
