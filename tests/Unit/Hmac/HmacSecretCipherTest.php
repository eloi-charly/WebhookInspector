<?php

namespace App\Tests\Unit\Hmac;

use App\Exception\HmacSecretDecryptionException;
use App\Service\Hmac\HmacSecretCipher;
use PHPUnit\Framework\TestCase;

final class HmacSecretCipherTest extends TestCase
{
    public function testSecretRoundTripsThroughEncryption(): void
    {
        $cipher = new HmacSecretCipher('a-test-application-secret');

        $encrypted = $cipher->encrypt('super-secret-value');

        self::assertNotSame('super-secret-value', $encrypted);
        self::assertSame('super-secret-value', $cipher->decrypt($encrypted));
    }

    public function testEachEncryptionUsesAFreshNonce(): void
    {
        $cipher = new HmacSecretCipher('a-test-application-secret');

        self::assertNotSame($cipher->encrypt('same-secret'), $cipher->encrypt('same-secret'));
    }

    public function testAnotherApplicationSecretCannotDecryptTheValue(): void
    {
        $encrypted = (new HmacSecretCipher('first-secret'))->encrypt('super-secret-value');

        $this->expectException(HmacSecretDecryptionException::class);

        (new HmacSecretCipher('second-secret'))->decrypt($encrypted);
    }

    public function testCanDecryptReportsOnlyDecryptableSecrets(): void
    {
        $cipher = new HmacSecretCipher('a-test-application-secret');
        $otherCipher = new HmacSecretCipher('another-application-secret');

        self::assertTrue($cipher->isConfigured());
        self::assertTrue($cipher->canDecrypt($cipher->encrypt('super-secret-value')));
        self::assertFalse($otherCipher->canDecrypt($cipher->encrypt('super-secret-value')));
        self::assertFalse($cipher->canDecrypt('not-a-valid-secret'));
    }

    public function testAnUnconfiguredCipherRefusesToEncryptOrDecrypt(): void
    {
        $cipher = new HmacSecretCipher('');

        self::assertFalse($cipher->isConfigured());
        self::assertFalse($cipher->canDecrypt('whatever'));

        try {
            $cipher->encrypt('super-secret-value');
            self::fail('Expected a LogicException when APP_SECRET is not configured.');
        } catch (\LogicException) {
            $this->addToAssertionCount(1);
        }
    }

    public function testTamperedCiphertextIsRejected(): void
    {
        $cipher = new HmacSecretCipher('a-test-application-secret');
        $encrypted = $cipher->encrypt('super-secret-value');
        $bytes = base64_decode($encrypted, true);
        self::assertIsString($bytes);
        $bytes[\strlen($bytes) - 1] = \chr(\ord($bytes[\strlen($bytes) - 1]) ^ 1);

        $this->expectException(HmacSecretDecryptionException::class);

        $cipher->decrypt(base64_encode($bytes));
    }
}
