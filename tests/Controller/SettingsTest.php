<?php

namespace App\Tests\Controller;

use App\Entity\Endpoint;
use App\Entity\HmacConfiguration;
use App\Enum\EndpointAllowedMethodsEnum;
use App\Enum\EndpointStatusEnum;
use App\Enum\HmacAlgorithmEnum;
use App\Enum\HmacEncodingEnum;
use App\Service\Hmac\HmacSecretCipher;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class SettingsTest extends WebTestCase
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

    public function testSettingsPageSummarizesSecretStatusesWithoutExposingSecrets(): void
    {
        $endpoint = $this->createEndpoint('Shopify');
        $this->createConfiguration($endpoint, 'Shopify commandes', encrypted: true);
        $this->createConfiguration($endpoint, 'Shopify remboursements', encrypted: false);
        $this->createConfiguration($endpoint, 'Shopify corrompu', encrypted: true, corrupt: true);

        $crawler = $this->client->request('GET', '/settings');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Paramètres');
        self::assertSelectorTextContains('.settings-page', 'Configurée');
        self::assertSelectorTextContains('.settings-table', 'Shopify commandes');
        self::assertSelectorTextContains('.settings-table', 'Secret enregistré');
        self::assertSelectorTextContains('.settings-table', 'Shopify remboursements');
        self::assertSelectorTextContains('.settings-table', 'Secret manquant');
        self::assertSelectorTextContains('.settings-table', 'Shopify corrompu');
        self::assertSelectorTextContains('.settings-table', 'Secret illisible');
        self::assertCount(3, $crawler->filter('.settings-table tbody tr'));
        self::assertStringNotContainsString('shared-secret', (string) $this->client->getResponse()->getContent());
        self::assertSelectorExists('.app-nav-link[href="/settings"]');
    }

    public function testSettingsPageWithoutEndpointOffersEndpointCreation(): void
    {
        $this->client->request('GET', '/settings');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.settings-empty-state', 'Aucun endpoint n’existe encore');
        self::assertSelectorTextContains('.settings-empty-state .btn-primary', 'Créer un endpoint');
    }

    public function testSettingsPageWithoutConfigurationOffersHmacCreation(): void
    {
        $this->createEndpoint('Stripe');

        $this->client->request('GET', '/settings');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.settings-empty-state', 'Aucune configuration HMAC pour le moment');
        self::assertSelectorTextContains('.settings-empty-state .btn-primary', 'Nouvelle configuration HMAC');
    }

    private function createEndpoint(string $name): Endpoint
    {
        $endpoint = (new Endpoint())
            ->setName($name)
            ->setAllowedMethods(EndpointAllowedMethodsEnum::ALL)
            ->setCreatedAt(new \DateTimeImmutable('-1 minute'))
            ->setExpiresAt(new \DateTimeImmutable('+1 hour'))
            ->setStatus(EndpointStatusEnum::ACTIVE);

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($endpoint);
        $entityManager->flush();

        return $endpoint;
    }

    private function createConfiguration(Endpoint $endpoint, string $name, bool $encrypted, bool $corrupt = false): HmacConfiguration
    {
        $configuration = (new HmacConfiguration())
            ->setEndpoint($endpoint)
            ->setName($name)
            ->setAlgorithm(HmacAlgorithmEnum::SHA256)
            ->setEncoding(HmacEncodingEnum::BASE64)
            ->setSignatureHeader('X-Signature')
            ->setCreatedAt(new \DateTimeImmutable('-1 minute'))
            ->setUpdatedAt(new \DateTimeImmutable('-1 minute'));

        if ($encrypted) {
            $configuration->setEncryptedSecret(
                $corrupt
                    ? base64_encode(random_bytes(40))
                    : static::getContainer()->get(HmacSecretCipher::class)->encrypt('shared-secret'),
            );
        }

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($configuration);
        $entityManager->flush();

        return $configuration;
    }
}
