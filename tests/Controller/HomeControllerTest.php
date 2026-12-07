<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HomeControllerTest extends WebTestCase
{
    public function testIndex(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.app-brand', 'Webhook Inspector');
        self::assertSelectorTextContains('nav[aria-label="Navigation principale"]', 'Tableau de bord');
        self::assertSelectorTextContains('main h1', 'Tableau de bord');
        self::assertSelectorTextContains('section[aria-labelledby="endpoints-title"]', 'Mes endpoints');
        self::assertSelectorTextContains('section[aria-labelledby="requests-title"]', 'Dernières requêtes reçues');
    }

    public function testSidebarUsesSemanticNavigationList(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertCount(5, $crawler->filter('aside.app-sidebar nav[aria-label="Navigation principale"] ul.app-nav-list > li'));
        self::assertCount(3, $crawler->filter('.app-nav-list .app-nav-link--disabled[aria-disabled="true"]'));
        self::assertCount(0, $crawler->filter('.app-nav-list a[href="#"]'));
    }

    public function testSidebarHighlightsCurrentPage(): void
    {
        $client = static::createClient();

        $crawler = $client->request('GET', '/');
        $active = $crawler->filter('.app-nav-list [aria-current="page"]');
        self::assertCount(1, $active);
        self::assertSame('Tableau de bord', trim($active->text()));

        $crawler = $client->request('GET', '/endpoint/new');
        $active = $crawler->filter('.app-nav-list [aria-current="page"]');
        self::assertCount(1, $active);
        self::assertSame('Endpoints', trim($active->text()));
    }
}
