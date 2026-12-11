<?php

namespace App\Tests\Unit\Hmac;

use App\Entity\HmacConfiguration;
use App\Enum\WebhookSecretStatusEnum;
use App\Service\Hmac\HmacSecretCipher;
use App\Service\Hmac\HmacSecretStatusPresenter;
use PHPUnit\Framework\TestCase;

final class HmacSecretStatusPresenterTest extends TestCase
{
    public function testItClassifiesConfigurationsAndCountsEachStatus(): void
    {
        $cipher = new HmacSecretCipher('a-test-application-secret');

        $missing = (new HmacConfiguration())->setName('Sans secret');
        $configured = (new HmacConfiguration())
            ->setName('Valide')
            ->setEncryptedSecret($cipher->encrypt('shared-secret'));
        $undecryptable = (new HmacConfiguration())
            ->setName('Illisible')
            ->setEncryptedSecret(base64_encode(random_bytes(40)));

        $summary = (new HmacSecretStatusPresenter($cipher))->present([$missing, $configured, $undecryptable]);

        self::assertCount(3, $summary->rows);
        self::assertSame($missing, $summary->rows[0]['configuration']);
        self::assertSame(WebhookSecretStatusEnum::MISSING, $summary->rows[0]['secretStatus']);
        self::assertSame(WebhookSecretStatusEnum::CONFIGURED, $summary->rows[1]['secretStatus']);
        self::assertSame(WebhookSecretStatusEnum::UNDECRYPTABLE, $summary->rows[2]['secretStatus']);
        self::assertSame(1, $summary->configuredCount);
        self::assertSame(1, $summary->missingCount);
        self::assertSame(1, $summary->undecryptableCount);
    }
}
