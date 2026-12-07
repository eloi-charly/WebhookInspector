<?php

namespace App\Service\Hmac;

use App\Dto\HmacValidationResult;
use App\Entity\CapturedRequest;
use App\Entity\HmacConfiguration;
use App\Enum\HmacEncodingEnum;
use App\Enum\HmacValidationStatusEnum;
use App\Exception\HmacSecretDecryptionException;

final readonly class HmacValidator
{
    public function __construct(
        private HmacSignatureCalculator $signatureCalculator,
    ) {
    }

    public function validate(CapturedRequest $capturedRequest, HmacConfiguration $configuration): HmacValidationResult
    {
        $signatureHeader = trim((string) $configuration->getSignatureHeader());

        if ('' === $signatureHeader || !$configuration->hasSecret()) {
            return new HmacValidationResult(
                HmacValidationStatusEnum::CONFIGURATION_INCOMPLETE,
                '' !== $signatureHeader ? $signatureHeader : '—',
            );
        }

        $receivedSignature = $this->signatureCalculator->extractSignature($capturedRequest, $signatureHeader);

        if (null === $receivedSignature) {
            return new HmacValidationResult(
                HmacValidationStatusEnum::SIGNATURE_MISSING,
                $signatureHeader,
            );
        }

        try {
            $computedSignature = $this->signatureCalculator->calculate($configuration, $capturedRequest->getBody());
        } catch (HmacSecretDecryptionException) {
            return new HmacValidationResult(
                HmacValidationStatusEnum::CONFIGURATION_INCOMPLETE,
                $signatureHeader,
            );
        }

        $prefix = $configuration->getPrefix() ?? '';
        $expectedSignature = $prefix.$computedSignature;
        $isValid = $this->signaturesMatch(
            $expectedSignature,
            $receivedSignature,
            $prefix,
            $configuration->getEncoding(),
        );

        return new HmacValidationResult(
            $isValid ? HmacValidationStatusEnum::VALID : HmacValidationStatusEnum::INVALID,
            $signatureHeader,
            $receivedSignature,
            $expectedSignature,
        );
    }

    private function signaturesMatch(
        string $expectedSignature,
        string $receivedSignature,
        string $prefix,
        HmacEncodingEnum $encoding,
    ): bool {
        if ('' !== $prefix) {
            if (!str_starts_with($receivedSignature, $prefix)) {
                return false;
            }

            $receivedSignature = substr($receivedSignature, \strlen($prefix));
        }

        $computedSignature = substr($expectedSignature, \strlen($prefix));

        if (HmacEncodingEnum::HEX === $encoding) {
            $computedSignature = strtolower($computedSignature);
            $receivedSignature = strtolower($receivedSignature);
        }

        return hash_equals($computedSignature, $receivedSignature);
    }
}
