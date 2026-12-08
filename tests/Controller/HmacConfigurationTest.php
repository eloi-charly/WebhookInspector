<?php

namespace App\Tests\Controller;

use App\Entity\Endpoint;
use App\Entity\HmacConfiguration;
use App\Enum\EndpointAllowedMethodsEnum;
use App\Enum\EndpointStatusEnum;
use App\Enum\HmacAlgorithmEnum;
use App\Enum\HmacEncodingEnum;
use App\Repository\HmacConfigurationRepository;
use App\Service\Hmac\HmacSecretCipher;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HmacConfigurationTest extends WebTestCase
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

    public function testIndexListsConfigurationsAndFiltersByEndpoint(): void
    {
        $shopify = $this->createEndpoint('Shopify');
        $stripe = $this->createEndpoint('Stripe');
        $this->createConfiguration($shopify, 'Shopify commandes');
        $this->createConfiguration($stripe, 'Stripe paiements');

        $crawler = $this->client->request('GET', '/hmac');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Configurations HMAC');
        self::assertCount(2, $crawler->filter('.hmac-table tbody tr'));
        self::assertSelectorTextContains('.hmac-table', 'Shopify commandes');
        self::assertSelectorTextContains('.hmac-table', 'Stripe paiements');
        self::assertSelectorTextContains('.hmac-table', 'Secret enregistré');
        self::assertStringNotContainsString('shared-secret', (string) $this->client->getResponse()->getContent());

        $crawler = $this->client->request('GET', '/hmac?endpoint='.$shopify->getId());

        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('.hmac-table tbody tr'));
        self::assertSelectorTextContains('.hmac-table', 'Shopify commandes');
        self::assertStringNotContainsString('Stripe paiements', $crawler->filter('.hmac-table')->text());
    }

    public function testIndexRejectsAnUnknownEndpointFilter(): void
    {
        $this->client->request('GET', '/hmac?endpoint=not-a-uuid');

        self::assertResponseStatusCodeSame(404);
    }

    public function testIndexWithoutConfigurationShowsTheEmptyStateAction(): void
    {
        $this->createEndpoint('Shopify');

        $crawler = $this->client->request('GET', '/hmac');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.hmac-empty-state', 'Aucune configuration HMAC pour le moment.');
        self::assertCount(1, $crawler->filter('.hmac-empty-state .hmac-actions a.btn-primary'));
        self::assertSelectorTextContains('.hmac-empty-state .hmac-actions', 'Créer une configuration');
    }

    public function testEditingAnUnknownConfigurationReturnsNotFound(): void
    {
        $this->client->request('GET', '/hmac/'.str_repeat('0', 36).'/edit');

        self::assertResponseStatusCodeSame(404);
    }

    public function testNewPageRendersTheCreationForm(): void
    {
        $endpoint = $this->createEndpoint('Shopify');

        $crawler = $this->client->request('GET', '/hmac/new?endpoint='.$endpoint->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Nouvelle configuration HMAC');
        self::assertSelectorExists('form[name="hmac_configuration"]');
        self::assertSelectorExists('select[name="hmac_configuration[algorithm]"]');
        self::assertSelectorExists('select[name="hmac_configuration[encoding]"]');
        self::assertSelectorExists('input[name="hmac_configuration[signatureHeader]"]');
        self::assertSelectorExists('input[name="hmac_configuration[secret]"]');
        self::assertSelectorTextContains('.request-form-header', 'Shopify');
    }

    public function testNewPageExplainsThatAnEndpointIsRequired(): void
    {
        $this->client->request('GET', '/hmac/new');

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('form[name="hmac_configuration"]');
        self::assertSelectorTextContains('.request-form-card', 'Aucun endpoint n’existe encore');
    }

    public function testAConfigurationCanBeCreatedWithAnEncryptedSecret(): void
    {
        $endpoint = $this->createEndpoint('Shopify');
        $crawler = $this->client->request('GET', '/hmac/new?endpoint='.$endpoint->getId());

        $form = $crawler->selectButton('Enregistrer')->form([
            'hmac_configuration[endpoint]' => (string) $endpoint->getId(),
            'hmac_configuration[name]' => 'Shopify commandes',
            'hmac_configuration[algorithm]' => 'sha512',
            'hmac_configuration[encoding]' => 'hex',
            'hmac_configuration[signatureHeader]' => 'X-Shopify-Hmac-Sha512',
            'hmac_configuration[prefix]' => 'sha512=',
            'hmac_configuration[secret]' => 'plain-shared-secret',
        ]);

        $this->client->submit($form);

        self::assertResponseStatusCodeSame(303);

        $configuration = static::getContainer()
            ->get(HmacConfigurationRepository::class)
            ->findOneBy(['name' => 'Shopify commandes']);

        self::assertInstanceOf(HmacConfiguration::class, $configuration);
        self::assertSame((string) $endpoint->getId(), (string) $configuration->getEndpoint()?->getId());
        self::assertSame(HmacAlgorithmEnum::SHA512, $configuration->getAlgorithm());
        self::assertSame(HmacEncodingEnum::HEX, $configuration->getEncoding());
        self::assertSame('X-Shopify-Hmac-Sha512', $configuration->getSignatureHeader());
        self::assertSame('sha512=', $configuration->getPrefix());
        self::assertNotNull($configuration->getEncryptedSecret());
        self::assertNotSame('plain-shared-secret', $configuration->getEncryptedSecret());
        self::assertSame(
            'plain-shared-secret',
            static::getContainer()->get(HmacSecretCipher::class)->decrypt($configuration->getEncryptedSecret()),
        );
        self::assertNotNull($configuration->getCreatedAt());
        self::assertNotNull($configuration->getUpdatedAt());
    }

    public function testTheSecretIsRequiredWhenCreatingAConfiguration(): void
    {
        $endpoint = $this->createEndpoint('Shopify');
        $crawler = $this->client->request('GET', '/hmac/new?endpoint='.$endpoint->getId());

        $form = $crawler->selectButton('Enregistrer')->form([
            'hmac_configuration[endpoint]' => (string) $endpoint->getId(),
            'hmac_configuration[name]' => 'Shopify commandes',
            'hmac_configuration[algorithm]' => 'sha256',
            'hmac_configuration[encoding]' => 'base64',
            'hmac_configuration[signatureHeader]' => 'X-Signature',
            'hmac_configuration[prefix]' => '',
            'hmac_configuration[secret]' => '',
        ]);

        $this->client->submit($form);

        self::assertResponseIsUnprocessable();
        self::assertSelectorTextContains('.app-field ul', 'Saisissez le secret partagé');
        self::assertNull(static::getContainer()->get(HmacConfigurationRepository::class)->findOneBy([]));
    }

    public function testTheSignatureHeaderMustBeAValidHttpHeaderName(): void
    {
        $endpoint = $this->createEndpoint('Shopify');
        $crawler = $this->client->request('GET', '/hmac/new?endpoint='.$endpoint->getId());

        $form = $crawler->selectButton('Enregistrer')->form([
            'hmac_configuration[endpoint]' => (string) $endpoint->getId(),
            'hmac_configuration[name]' => 'Shopify commandes',
            'hmac_configuration[algorithm]' => 'sha256',
            'hmac_configuration[encoding]' => 'base64',
            'hmac_configuration[signatureHeader]' => 'X Signature With Spaces',
            'hmac_configuration[prefix]' => '',
            'hmac_configuration[secret]' => 'plain-shared-secret',
        ]);
        $this->client->submit($form);

        self::assertResponseIsUnprocessable();
        self::assertSelectorTextContains('.app-field ul', 'caractères autorisés');
        self::assertNull(static::getContainer()->get(HmacConfigurationRepository::class)->findOneBy([]));
    }

    public function testEditPageNeverDisplaysTheStoredSecret(): void
    {
        $endpoint = $this->createEndpoint('Shopify');
        $configuration = $this->createConfiguration($endpoint, 'Shopify commandes');

        $this->client->request('GET', '/hmac/'.$configuration->getId().'/edit');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Modifier la configuration HMAC');
        self::assertSelectorTextContains('.hmac-secret-status', 'Secret enregistré');
        self::assertSelectorNotExists('input[value="shared-secret"]');
        self::assertStringNotContainsString('shared-secret', (string) $this->client->getResponse()->getContent());
    }

    public function testEditingWithoutASecretKeepsTheStoredSecret(): void
    {
        $endpoint = $this->createEndpoint('Shopify');
        $configuration = $this->createConfiguration($endpoint, 'Shopify commandes');
        $encryptedSecret = $configuration->getEncryptedSecret();
        self::assertNotNull($encryptedSecret);

        $crawler = $this->client->request('GET', '/hmac/'.$configuration->getId().'/edit');
        $form = $crawler->selectButton('Enregistrer les modifications')->form([
            'hmac_configuration[name]' => 'Shopify commandes v2',
            'hmac_configuration[algorithm]' => 'sha256',
            'hmac_configuration[encoding]' => 'base64',
            'hmac_configuration[signatureHeader]' => 'X-Signature',
            'hmac_configuration[prefix]' => '',
            'hmac_configuration[secret]' => '',
        ]);
        $this->client->submit($form);

        self::assertResponseStatusCodeSame(303);

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->clear();
        $updated = static::getContainer()->get(HmacConfigurationRepository::class)->find($configuration->getId());

        self::assertInstanceOf(HmacConfiguration::class, $updated);
        self::assertSame('Shopify commandes v2', $updated->getName());
        self::assertSame($encryptedSecret, $updated->getEncryptedSecret());
    }

    public function testEditingWithASecretReplacesTheStoredSecret(): void
    {
        $endpoint = $this->createEndpoint('Shopify');
        $configuration = $this->createConfiguration($endpoint, 'Shopify commandes');

        $crawler = $this->client->request('GET', '/hmac/'.$configuration->getId().'/edit');
        $form = $crawler->selectButton('Enregistrer les modifications')->form([
            'hmac_configuration[name]' => 'Shopify commandes',
            'hmac_configuration[algorithm]' => 'sha256',
            'hmac_configuration[encoding]' => 'hex',
            'hmac_configuration[signatureHeader]' => 'X-Signature',
            'hmac_configuration[prefix]' => '',
            'hmac_configuration[secret]' => 'replacement-secret',
        ]);
        $this->client->submit($form);

        self::assertResponseStatusCodeSame(303);

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->clear();
        $updated = static::getContainer()->get(HmacConfigurationRepository::class)->find($configuration->getId());

        self::assertInstanceOf(HmacConfiguration::class, $updated);
        self::assertNotNull($updated->getEncryptedSecret());
        self::assertSame(
            'replacement-secret',
            static::getContainer()->get(HmacSecretCipher::class)->decrypt($updated->getEncryptedSecret()),
        );
    }

    public function testAConfigurationCanBeDeletedWithACsrfToken(): void
    {
        $endpoint = $this->createEndpoint('Shopify');
        $configuration = $this->createConfiguration($endpoint, 'Shopify commandes');

        $crawler = $this->client->request('GET', '/hmac');
        $token = $crawler->filter('button[data-delete-hmac]')->attr('data-hmac-token');
        self::assertNotNull($token);

        $this->client->request('POST', '/hmac/'.$configuration->getId().'/delete', ['_token' => $token]);

        self::assertResponseStatusCodeSame(303);
        self::assertNull(static::getContainer()->get(HmacConfigurationRepository::class)->find($configuration->getId()));
    }

    public function testDeletingWithoutAValidCsrfTokenIsForbidden(): void
    {
        $endpoint = $this->createEndpoint('Shopify');
        $configuration = $this->createConfiguration($endpoint, 'Shopify commandes');

        $this->client->request('POST', '/hmac/'.$configuration->getId().'/delete', ['_token' => 'invalid']);

        self::assertResponseStatusCodeSame(403);
        self::assertNotNull(static::getContainer()->get(HmacConfigurationRepository::class)->find($configuration->getId()));
    }

    public function testTheEndpointPageShowsItsHmacConfigurations(): void
    {
        $endpoint = $this->createEndpoint('Shopify');
        $this->createConfiguration($endpoint, 'Shopify commandes');

        $this->client->request('GET', '/endpoint/'.$endpoint->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.endpoint-hmac', 'Shopify commandes');
        self::assertSelectorTextContains('.endpoint-hmac', 'X-Signature');
        self::assertSelectorExists('.endpoint-hmac a[href="/hmac/new?endpoint='.$endpoint->getId().'"]');
    }

    public function testTheValidationStatesPageExplainsTheFourOutcomes(): void
    {
        $this->client->request('GET', '/hmac/validation-states');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.hmac-state-grid', 'VALID');
        self::assertSelectorTextContains('.hmac-state-grid', 'INVALID');
        self::assertSelectorTextContains('.hmac-state-grid', 'SIGNATURE ABSENTE');
        self::assertSelectorTextContains('.hmac-state-grid', 'CONFIGURATION INCOMPLÈTE');
    }

    public function testTheHmacNavigationEntryIsActiveOnHmacPages(): void
    {
        $this->client->request('GET', '/hmac');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.app-nav-link[aria-current="page"]');
        self::assertSelectorTextContains('.app-nav-link[aria-current="page"]', 'HMAC');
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

    private function createConfiguration(Endpoint $endpoint, string $name): HmacConfiguration
    {
        $configuration = (new HmacConfiguration())
            ->setEndpoint($endpoint)
            ->setName($name)
            ->setAlgorithm(HmacAlgorithmEnum::SHA256)
            ->setEncoding(HmacEncodingEnum::BASE64)
            ->setSignatureHeader('X-Signature')
            ->setEncryptedSecret(static::getContainer()->get(HmacSecretCipher::class)->encrypt('shared-secret'))
            ->setCreatedAt(new \DateTimeImmutable('-1 minute'))
            ->setUpdatedAt(new \DateTimeImmutable('-1 minute'));

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($configuration);
        $entityManager->flush();

        return $configuration;
    }
}
