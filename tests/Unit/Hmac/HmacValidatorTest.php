<?php

namespace App\Tests\Unit\Hmac;

use App\Entity\CapturedRequest;
use App\Entity\HmacConfiguration;
use App\Enum\HmacAlgorithmEnum;
use App\Enum\HmacEncodingEnum;
use App\Enum\HmacValidationStatusEnum;
use App\Service\Hmac\HmacSecretCipher;
use App\Service\Hmac\HmacSignatureCalculator;
use App\Service\Hmac\HmacValidator;
use PHPUnit\Framework\TestCase;

final class HmacValidatorTest extends TestCase
{
    private const string BODY = '{"event":"order.created","id":12345}';
    private const string SECRET = 'shared-secret';

    private HmacSecretCipher $cipher;
    private HmacValidator $validator;

    protected function setUp(): void
    {
        $this->cipher = new HmacSecretCipher('a-test-application-secret');
        $this->validator = new HmacValidator(new HmacSignatureCalculator($this->cipher));
    }

    public function testAValidHexSignatureIsAccepted(): void
    {
        $configuration = $this->createConfiguration(HmacAlgorithmEnum::SHA256, HmacEncodingEnum::HEX);
        $signature = hash_hmac('sha256', self::BODY, self::SECRET);

        $result = $this->validator->validate($this->createRequest(['X-Signature' => [$signature]]), $configuration);

        self::assertSame(HmacValidationStatusEnum::VALID, $result->status);
        self::assertTrue($result->isValid());
        self::assertSame($signature, $result->receivedSignature);
        self::assertSame($signature, $result->computedSignature);
    }

    public function testHexSignaturesAreComparedCaseInsensitively(): void
    {
        $configuration = $this->createConfiguration(HmacAlgorithmEnum::SHA512, HmacEncodingEnum::HEX);
        $signature = hash_hmac('sha512', self::BODY, self::SECRET);

        $result = $this->validator->validate(
            $this->createRequest(['X-Signature' => [strtoupper($signature)]]),
            $configuration,
        );

        self::assertSame(HmacValidationStatusEnum::VALID, $result->status);
    }

    public function testABase64SignatureWithPrefixIsAccepted(): void
    {
        $configuration = $this->createConfiguration(
            HmacAlgorithmEnum::SHA256,
            HmacEncodingEnum::BASE64,
            prefix: 'sha256=',
        );
        $signature = base64_encode(hash_hmac('sha256', self::BODY, self::SECRET, true));

        $result = $this->validator->validate(
            $this->createRequest(['X-Signature' => ['sha256='.$signature]]),
            $configuration,
        );

        self::assertSame(HmacValidationStatusEnum::VALID, $result->status);
        self::assertSame('sha256='.$signature, $result->computedSignature);
    }

    public function testASignatureWithoutTheConfiguredPrefixIsRejected(): void
    {
        $configuration = $this->createConfiguration(
            HmacAlgorithmEnum::SHA256,
            HmacEncodingEnum::BASE64,
            prefix: 'sha256=',
        );
        $signature = base64_encode(hash_hmac('sha256', self::BODY, self::SECRET, true));

        $result = $this->validator->validate(
            $this->createRequest(['X-Signature' => [$signature]]),
            $configuration,
        );

        self::assertSame(HmacValidationStatusEnum::INVALID, $result->status);
    }

    public function testAnInvalidSignatureIsRejected(): void
    {
        $configuration = $this->createConfiguration(HmacAlgorithmEnum::SHA256, HmacEncodingEnum::HEX);

        $result = $this->validator->validate(
            $this->createRequest(['X-Signature' => [str_repeat('a', 64)]]),
            $configuration,
        );

        self::assertSame(HmacValidationStatusEnum::INVALID, $result->status);
        self::assertNotNull($result->computedSignature);
        self::assertNotSame($result->computedSignature, $result->receivedSignature);
    }

    public function testTheSignatureIsComputedOnTheRawBody(): void
    {
        $configuration = $this->createConfiguration(HmacAlgorithmEnum::SHA256, HmacEncodingEnum::HEX);
        $signature = hash_hmac('sha256', self::BODY, self::SECRET);

        $request = (new CapturedRequest())
            ->setMethod('POST')
            ->setPath('/webhooks/test')
            ->setHeader(['X-Signature' => [$signature]])
            ->setBody(self::BODY."\n");

        $result = $this->validator->validate($request, $configuration);

        self::assertSame(HmacValidationStatusEnum::INVALID, $result->status);
    }

    public function testAMissingSignatureHeaderIsReportedDistinctly(): void
    {
        $configuration = $this->createConfiguration(HmacAlgorithmEnum::SHA256, HmacEncodingEnum::HEX);

        $result = $this->validator->validate(
            $this->createRequest(['Content-Type' => ['application/json']]),
            $configuration,
        );

        self::assertSame(HmacValidationStatusEnum::SIGNATURE_MISSING, $result->status);
        self::assertNull($result->receivedSignature);
    }

    public function testAConfigurationWithoutSecretIsIncomplete(): void
    {
        $configuration = (new HmacConfiguration())
            ->setName('Sans secret')
            ->setAlgorithm(HmacAlgorithmEnum::SHA256)
            ->setEncoding(HmacEncodingEnum::HEX)
            ->setSignatureHeader('X-Signature');

        $result = $this->validator->validate(
            $this->createRequest(['X-Signature' => [str_repeat('a', 64)]]),
            $configuration,
        );

        self::assertSame(HmacValidationStatusEnum::CONFIGURATION_INCOMPLETE, $result->status);
    }

    public function testAnUndecryptableSecretIsReportedAsAnIncompleteConfiguration(): void
    {
        $configuration = (new HmacConfiguration())
            ->setName('Secret corrompu')
            ->setAlgorithm(HmacAlgorithmEnum::SHA256)
            ->setEncoding(HmacEncodingEnum::HEX)
            ->setSignatureHeader('X-Signature')
            ->setEncryptedSecret(base64_encode(random_bytes(40)));

        $result = $this->validator->validate(
            $this->createRequest(['X-Signature' => [str_repeat('a', 64)]]),
            $configuration,
        );

        self::assertSame(HmacValidationStatusEnum::CONFIGURATION_INCOMPLETE, $result->status);
    }

    private function createConfiguration(
        HmacAlgorithmEnum $algorithm,
        HmacEncodingEnum $encoding,
        ?string $prefix = null,
    ): HmacConfiguration {
        return (new HmacConfiguration())
            ->setName('Shopify')
            ->setAlgorithm($algorithm)
            ->setEncoding($encoding)
            ->setSignatureHeader('X-Signature')
            ->setPrefix($prefix)
            ->setEncryptedSecret($this->cipher->encrypt(self::SECRET));
    }

    /**
     * @param array<string, array<int, string|null>> $headers
     */
    private function createRequest(array $headers): CapturedRequest
    {
        return (new CapturedRequest())
            ->setMethod('POST')
            ->setPath('/webhooks/test')
            ->setHeader($headers)
            ->setBody(self::BODY);
    }
}
