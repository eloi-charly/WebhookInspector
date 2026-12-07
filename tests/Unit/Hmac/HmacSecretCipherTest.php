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
