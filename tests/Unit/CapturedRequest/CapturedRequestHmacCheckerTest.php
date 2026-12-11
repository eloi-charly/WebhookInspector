<?php

namespace App\Tests\Unit\CapturedRequest;

use App\Entity\CapturedRequest;
use App\Entity\Endpoint;
use App\Entity\HmacConfiguration;
use App\Enum\HmacAlgorithmEnum;
use App\Enum\HmacEncodingEnum;
use App\Enum\HmacValidationStatusEnum;
use App\Repository\HmacConfigurationRepository;
use App\Service\CapturedRequest\CapturedRequestHmacChecker;
use App\Service\Hmac\HmacSecretCipher;
use App\Service\Hmac\HmacSignatureCalculator;
use App\Service\Hmac\HmacValidator;
use PHPUnit\Framework\TestCase;

final class CapturedRequestHmacCheckerTest extends TestCase
{
    private const string BODY = '{"event":"order.created"}';
    private const string SECRET = 'shared-secret';

    public function testItChecksEveryConfigurationOfTheEndpoint(): void
    {
        $cipher = new HmacSecretCipher('a-test-application-secret');
        $validator = new HmacValidator(new HmacSignatureCalculator($cipher));

        $first = $this->createConfiguration($cipher, 'Aucune');
        $second = $this->createConfiguration($cipher, 'Autre');

        $repository = self::createStub(HmacConfigurationRepository::class);
        $repository->method('findByEndpoint')->willReturn([$first, $second]);

        $signature = hash_hmac('sha256', self::BODY, self::SECRET);
        $request = (new CapturedRequest())
            ->setMethod('POST')
            ->setPath('/webhooks/test')
            ->setHeader(['X-Signature' => [$signature]])
            ->setBody(self::BODY);

        $checks = (new CapturedRequestHmacChecker($repository, $validator))->checkAll($request, new Endpoint());

        self::assertCount(2, $checks);
        self::assertSame($first, $checks[0]->configuration);
        self::assertSame($second, $checks[1]->configuration);
        self::assertSame(HmacValidationStatusEnum::VALID, $checks[0]->result->status);
        self::assertSame(HmacValidationStatusEnum::VALID, $checks[1]->result->status);
    }

    public function testItReturnsNoCheckWithoutConfiguration(): void
    {
        $cipher = new HmacSecretCipher('a-test-application-secret');
        $validator = new HmacValidator(new HmacSignatureCalculator($cipher));

        $repository = self::createStub(HmacConfigurationRepository::class);
        $repository->method('findByEndpoint')->willReturn([]);

        $checks = (new CapturedRequestHmacChecker($repository, $validator))->checkAll(new CapturedRequest(), new Endpoint());

        self::assertSame([], $checks);
    }

    private function createConfiguration(HmacSecretCipher $cipher, string $name): HmacConfiguration
    {
        return (new HmacConfiguration())
            ->setName($name)
            ->setAlgorithm(HmacAlgorithmEnum::SHA256)
            ->setEncoding(HmacEncodingEnum::HEX)
            ->setSignatureHeader('X-Signature')
            ->setEncryptedSecret($cipher->encrypt(self::SECRET));
    }
}
