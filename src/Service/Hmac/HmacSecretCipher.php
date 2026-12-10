<?php

namespace App\Service\Hmac;

use App\Exception\HmacSecretDecryptionException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class HmacSecretCipher
{
    private ?string $key;

    public function __construct(
        #[Autowire('%kernel.secret%')]
        string $appSecret,
    ) {
        $this->key = '' !== $appSecret ? hash('sha256', $appSecret, true) : null;
    }

    public function isConfigured(): bool
    {
        return null !== $this->key;
    }

    public function canDecrypt(string $encryptedSecret): bool
    {
        if (null === $this->key) {
            return false;
        }

        try {
            $this->decrypt($encryptedSecret);
        } catch (HmacSecretDecryptionException) {
            return false;
        }

        return true;
    }

    public function encrypt(string $plainSecret): string
    {
        $key = $this->key;

        if (null === $key) {
            throw new \LogicException('APP_SECRET doit être configuré pour chiffrer les secrets HMAC.');
        }

        if ('' === $plainSecret) {
            throw new \InvalidArgumentException('Le secret HMAC ne peut pas être vide.');
        }

        $nonce = random_bytes(\SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ciphertext = sodium_crypto_secretbox($plainSecret, $nonce, $key);

        return base64_encode($nonce.$ciphertext);
    }

    public function decrypt(string $encryptedSecret): string
    {
        $key = $this->key;

        if (null === $key) {
            throw new \LogicException('APP_SECRET doit être configuré pour déchiffrer les secrets HMAC.');
        }

        $decoded = base64_decode($encryptedSecret, true);

        if (false === $decoded || \strlen($decoded) < \SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + \SODIUM_CRYPTO_SECRETBOX_MACBYTES) {
            throw new HmacSecretDecryptionException('Le secret HMAC chiffré est invalide.');
        }

        $nonce = substr($decoded, 0, \SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ciphertext = substr($decoded, \SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $plainSecret = sodium_crypto_secretbox_open($ciphertext, $nonce, $key);

        if (false === $plainSecret) {
            throw new HmacSecretDecryptionException('Le secret HMAC n’a pas pu être déchiffré.');
        }

        return $plainSecret;
    }
}
