<?php

namespace App\Tests\Unit\Hmac;

use App\Entity\CapturedRequest;
use App\Entity\HmacConfiguration;
use App\Enum\HmacAlgorithmEnum;
use App\Enum\HmacEncodingEnum;
use App\Service\Hmac\HmacSecretCipher;
use App\Service\Hmac\HmacSignatureCalculator;
use PHPUnit\Framework\TestCase;

final class HmacSignatureCalculatorTest extends TestCase
{
    private HmacSecretCipher $cipher;
    private HmacSignatureCalculator $calculator;

    protected function setUp(): void
    {
        $this->cipher = new HmacSecretCipher('a-test-application-secret');
        $this->calculator = new HmacSignatureCalculator($this->cipher);
    }

    public function testItCalculatesASha256HexSignature(): void
    {
        $configuration = $this->createConfiguration(HmacAlgorithmEnum::SHA256, HmacEncodingEnum::HEX);
        $body = '{"event":"order.created"}';

        self::assertSame(
            hash_hmac('sha256', $body, 'shared-secret'),
            $this->calculator->calculate($configuration, $body),
        );
    }

    public function testItCalculatesASha512Base64Signature(): void
    {
        $configuration = $this->createConfiguration(HmacAlgorithmEnum::SHA512, HmacEncodingEnum::BASE64);
        $body = '{"event":"order.created"}';

        self::assertSame(
            base64_encode(hash_hmac('sha512', $body, 'shared-secret', true)),
            $this->calculator->calculate($configuration, $body),
        );
    }

    public function testItFindsTheSignatureHeaderCaseInsensitively(): void
    {
        $request = $this->createRequest(['X-Shopify-Hmac-Sha256' => ['abc123']]);

        self::assertSame(
            'abc123',
            $this->calculator->extractSignature($request, 'x-shopify-hmac-sha256'),
        );
    }

    public function testItReturnsNullWhenTheHeaderIsMissing(): void
    {
        $request = $this->createRequest(['Content-Type' => ['application/json']]);

        self::assertNull($this->calculator->extractSignature($request, 'X-Signature'));
    }

    public function testItReturnsNullWhenTheHeaderIsEmpty(): void
    {
        $request = $this->createRequest(['X-Signature' => ['  ']]);

        self::assertNull($this->calculator->extractSignature($request, 'X-Signature'));
    }

    private function createConfiguration(
        HmacAlgorithmEnum $algorithm,
        HmacEncodingEnum $encoding,
    ): HmacConfiguration {
        return (new HmacConfiguration())
            ->setName('Shopify')
            ->setAlgorithm($algorithm)
            ->setEncoding($encoding)
            ->setSignatureHeader('X-Signature')
            ->setEncryptedSecret($this->cipher->encrypt('shared-secret'));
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
            ->setBody('{"event":"order.created"}');
    }
}
