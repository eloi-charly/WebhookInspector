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
}
