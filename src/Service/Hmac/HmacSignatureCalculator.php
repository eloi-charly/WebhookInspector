<?php

namespace App\Service\Hmac;

use App\Entity\CapturedRequest;
use App\Entity\HmacConfiguration;
use App\Enum\HmacEncodingEnum;

final readonly class HmacSignatureCalculator
{
    public function __construct(
        private HmacSecretCipher $secretCipher,
    ) {
    }

    public function calculate(HmacConfiguration $configuration, string $rawBody): string
    {
        $encryptedSecret = $configuration->getEncryptedSecret();

        if (null === $encryptedSecret || '' === $encryptedSecret) {
            throw new \InvalidArgumentException('La configuration HMAC ne contient aucun secret.');
        }

        $secret = $this->secretCipher->decrypt($encryptedSecret);
        $rawSignature = hash_hmac(
            $configuration->getAlgorithm()->hashAlgorithm(),
            $rawBody,
            $secret,
            true,
        );

        return HmacEncodingEnum::BASE64 === $configuration->getEncoding()
            ? base64_encode($rawSignature)
            : bin2hex($rawSignature);
    }

    public function extractSignature(CapturedRequest $capturedRequest, string $signatureHeader): ?string
    {
        foreach ($capturedRequest->getHeader() as $headerName => $values) {
            if (0 !== strcasecmp((string) $headerName, $signatureHeader)) {
                continue;
            }

            foreach ($values as $value) {
                if (null !== $value && '' !== trim($value)) {
                    return trim($value);
                }
            }

            return null;
        }

        return null;
    }
}
