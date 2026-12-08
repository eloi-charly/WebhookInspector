<?php

namespace App\Tests\Controller;

use App\Entity\CapturedRequest;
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

final class HmacValidationTest extends WebTestCase
{
    private const string BODY = '{"event":"order.created","id":12345}';
    private const string SECRET = 'shared-secret';

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->createSchema($entityManager->getMetadataFactory()->getAllMetadata());
    }

    public function testTheValidationPageExplainsWhenNoRequestExists(): void
    {
        $this->client->request('GET', '/hmac/validate');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Valider une signature');
        self::assertSelectorTextContains('.hmac-validate-form-card', 'Aucune requête capturée');
    }

    public function testTheValidationButtonIsDisabledWhenNoConfigurationExists(): void
    {
        $endpoint = $this->createEndpoint('Shopify');
        $this->createCapturedRequest($endpoint, $this->headers(null));

        $this->client->request('GET', '/hmac/validate');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('button[type="submit"][disabled]');
        self::assertSelectorTextContains('.app-note--warning', 'Aucune configuration HMAC');
    }

    public function testAValidSignatureIsReportedAsValid(): void
    {
        $endpoint = $this->createEndpoint('Shopify');
        $configuration = $this->createConfiguration($endpoint);
        $signature = $this->sign(self::BODY);
        $capturedRequest = $this->createCapturedRequest($endpoint, $this->headers($signature));

        $crawler = $this->client->request('GET', '/hmac/validate?request='.$capturedRequest->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('option[value="'.$capturedRequest->getId().'"][selected]');

        $this->client->submit($crawler->selectButton('Valider la signature')->form([
            'hmac_validation[capturedRequest]' => (string) $capturedRequest->getId(),
            'hmac_validation[hmacConfiguration]' => (string) $configuration->getId(),
        ]));

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.hmac-result-card', 'VALID');
        self::assertStringContainsString($signature, (string) $this->client->getResponse()->getContent());
        self::assertStringContainsString('hash_equals', (string) $this->client->getResponse()->getContent());
    }

    public function testAnInvalidSignatureIsReportedAsInvalid(): void
    {
        $endpoint = $this->createEndpoint('Shopify');
        $configuration = $this->createConfiguration($endpoint);
        $capturedRequest = $this->createCapturedRequest($endpoint, $this->headers(str_repeat('a', 44)));

        $crawler = $this->client->request('GET', '/hmac/validate');

        $this->client->submit($crawler->selectButton('Valider la signature')->form([
            'hmac_validation[capturedRequest]' => (string) $capturedRequest->getId(),
            'hmac_validation[hmacConfiguration]' => (string) $configuration->getId(),
        ]));

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.hmac-result-card', 'INVALID');
        self::assertSelectorTextContains('.hmac-result-card', 'Vérifiez le secret');
    }

    public function testAMissingSignatureHeaderIsReportedDistinctly(): void
    {
        $endpoint = $this->createEndpoint('Shopify');
        $configuration = $this->createConfiguration($endpoint);
        $capturedRequest = $this->createCapturedRequest($endpoint, $this->headers(null));

        $crawler = $this->client->request('GET', '/hmac/validate');

        $this->client->submit($crawler->selectButton('Valider la signature')->form([
            'hmac_validation[capturedRequest]' => (string) $capturedRequest->getId(),
            'hmac_validation[hmacConfiguration]' => (string) $configuration->getId(),
        ]));

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.hmac-result-card .status-badge', 'SIGNATURE ABSENTE');
        self::assertSelectorTextContains('.hmac-result-card', 'En-tête absent de la requête');
    }

    public function testAnIncompleteConfigurationIsNotReportedAsAnInvalidSignature(): void
    {
        $endpoint = $this->createEndpoint('Shopify');
        $configuration = $this->createConfiguration($endpoint, secret: null);
        $capturedRequest = $this->createCapturedRequest($endpoint, $this->headers($this->sign(self::BODY)));

        $crawler = $this->client->request('GET', '/hmac/validate');

        $this->client->submit($crawler->selectButton('Valider la signature')->form([
            'hmac_validation[capturedRequest]' => (string) $capturedRequest->getId(),
            'hmac_validation[hmacConfiguration]' => (string) $configuration->getId(),
        ]));

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.hmac-result-card .status-badge', 'CONFIGURATION INCOMPLÈTE');
        self::assertSelectorTextNotContains('.hmac-result-card .status-badge', 'INVALID');
    }

    public function testAConfigurationFromAnotherEndpointIsRejected(): void
    {
        $shopify = $this->createEndpoint('Shopify');
        $stripe = $this->createEndpoint('Stripe');
        $shopifyConfiguration = $this->createConfiguration($shopify);
        $stripeConfiguration = $this->createConfiguration($stripe);
        $capturedRequest = $this->createCapturedRequest($shopify, $this->headers($this->sign(self::BODY)));

        $crawler = $this->client->request('GET', '/hmac/validate');

        $this->client->submit($crawler->selectButton('Valider la signature')->form([
            'hmac_validation[capturedRequest]' => (string) $capturedRequest->getId(),
            'hmac_validation[hmacConfiguration]' => (string) $stripeConfiguration->getId(),
        ]));

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.app-field ul', 'n’appartient pas à l’endpoint');
        self::assertSelectorNotExists('#hmac-result-title');
        self::assertNotSame($shopifyConfiguration->getId(), $stripeConfiguration->getId());
    }

    public function testTheCapturedRequestHmacTabChecksEveryEndpointConfiguration(): void
    {
        $endpoint = $this->createEndpoint('Shopify');
        $this->createConfiguration($endpoint, name: 'Signature principale');
        $this->createConfiguration(
            $endpoint,
            name: 'Ancienne signature',
            encoding: HmacEncodingEnum::HEX,
            prefix: null,
        );
        $signature = $this->sign(self::BODY);
        $capturedRequest = $this->createCapturedRequest($endpoint, $this->headers($signature));

        $crawler = $this->client->request('GET', '/requests/'.$capturedRequest->getId().'?tab=hmac');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.request-tab.is-active', 'HMAC Verification');
        self::assertCount(2, $crawler->filter('.hmac-check'));
        self::assertStringContainsString('Signature principale', $crawler->filter('.hmac-check-list')->text());
        self::assertStringContainsString($signature, (string) $this->client->getResponse()->getContent());
        self::assertStringContainsString('VALID', $crawler->filter('.hmac-check-list')->text());
    }

    public function testTheCapturedRequestHmacTabExplainsWhenNoConfigurationExists(): void
    {
        $endpoint = $this->createEndpoint('Shopify');
        $capturedRequest = $this->createCapturedRequest($endpoint, $this->headers(null));

        $this->client->request('GET', '/requests/'.$capturedRequest->getId().'?tab=hmac');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.request-tab-panel', 'Aucune configuration HMAC n’est définie');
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

    private function createConfiguration(
        Endpoint $endpoint,
        string $name = 'Shopify commandes',
        ?string $secret = self::SECRET,
        HmacEncodingEnum $encoding = HmacEncodingEnum::BASE64,
        ?string $prefix = 'sha256=',
    ): HmacConfiguration {
        $configuration = (new HmacConfiguration())
            ->setEndpoint($endpoint)
            ->setName($name)
            ->setAlgorithm(HmacAlgorithmEnum::SHA256)
            ->setEncoding($encoding)
            ->setSignatureHeader('X-Signature')
            ->setPrefix($prefix)
            ->setCreatedAt(new \DateTimeImmutable('-1 minute'))
            ->setUpdatedAt(new \DateTimeImmutable('-1 minute'));

        if (null !== $secret) {
            $configuration->setEncryptedSecret(
                static::getContainer()->get(HmacSecretCipher::class)->encrypt($secret),
            );
        }

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($configuration);
        $entityManager->flush();

        return $configuration;
    }

    /**
     * @param array<string, array<int, string|null>> $extraHeaders
     */
    private function createCapturedRequest(Endpoint $endpoint, array $extraHeaders): CapturedRequest
    {
        $capturedRequest = (new CapturedRequest())
            ->setEndpoint($endpoint)
            ->setMethod('POST')
            ->setPath('/webhooks/'.$endpoint->getId())
            ->setHeader(['content-type' => ['application/json']] + $extraHeaders)
            ->setQueryParameters([])
            ->setIpAddress('203.0.113.10')
            ->setUserAgent('PHPUnit')
            ->setBody(self::BODY)
            ->setContentType('application/json')
            ->setBodySize(\strlen(self::BODY))
            ->setResponseStatus(200)
            ->setReceivedAt(new \DateTimeImmutable('2026-12-07 10:00'));

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($capturedRequest);
        $entityManager->flush();

        return $capturedRequest;
    }

    /**
     * @return array<string, array<int, string|null>>
     */
    private function headers(?string $signature): array
    {
        if (null === $signature) {
            return [];
        }

        return ['x-signature' => ['sha256='.$signature]];
    }

    private function sign(string $body): string
    {
        return base64_encode(hash_hmac('sha256', $body, self::SECRET, true));
    }
}
