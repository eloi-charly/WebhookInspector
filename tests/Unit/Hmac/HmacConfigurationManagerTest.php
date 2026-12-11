<?php

namespace App\Tests\Unit\Hmac;

use App\Entity\HmacConfiguration;
use App\Repository\HmacConfigurationRepository;
use App\Service\Hmac\HmacConfigurationManager;
use App\Service\Hmac\HmacSecretCipher;
use PHPUnit\Framework\TestCase;

final class HmacConfigurationManagerTest extends TestCase
{
    private HmacSecretCipher $cipher;

    protected function setUp(): void
    {
        $this->cipher = new HmacSecretCipher('a-test-application-secret');
    }

    public function testCreateEncryptsTheSecretStampsAndPersists(): void
    {
        $now = new \DateTimeImmutable('2026-12-11 10:00:00');
        $configuration = new HmacConfiguration();
        $repository = $this->createRepositoryExpectingSaveOnce($configuration);

        (new HmacConfigurationManager($this->cipher, $repository))->create($configuration, 'shared-secret', $now);

        self::assertNotNull($configuration->getEncryptedSecret());
        self::assertSame('shared-secret', $this->cipher->decrypt($configuration->getEncryptedSecret()));
        self::assertSame($now, $configuration->getCreatedAt());
        self::assertSame($now, $configuration->getUpdatedAt());
    }

    public function testUpdateWithABlankSecretKeepsTheStoredSecret(): void
    {
        $now = new \DateTimeImmutable('2026-12-11 11:00:00');
        $storedSecret = $this->cipher->encrypt('previous-secret');
        $configuration = (new HmacConfiguration())->setEncryptedSecret($storedSecret);
        $repository = $this->createRepositoryExpectingSaveOnce($configuration);

        (new HmacConfigurationManager($this->cipher, $repository))->update($configuration, '   ', $now);

        self::assertSame($storedSecret, $configuration->getEncryptedSecret());
        self::assertSame($now, $configuration->getUpdatedAt());
    }

    public function testUpdateWithASecretReplacesTheStoredSecret(): void
    {
        $now = new \DateTimeImmutable('2026-12-11 12:00:00');
        $configuration = (new HmacConfiguration())->setEncryptedSecret($this->cipher->encrypt('previous-secret'));
        $repository = $this->createRepositoryExpectingSaveOnce($configuration);

        (new HmacConfigurationManager($this->cipher, $repository))->update($configuration, 'new-secret', $now);

        self::assertNotNull($configuration->getEncryptedSecret());
        self::assertSame('new-secret', $this->cipher->decrypt($configuration->getEncryptedSecret()));
        self::assertSame($now, $configuration->getUpdatedAt());
    }

    private function createRepositoryExpectingSaveOnce(HmacConfiguration $configuration): HmacConfigurationRepository
    {
        $repository = $this->getMockBuilder(HmacConfigurationRepository::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['save'])
            ->getMock();
        $repository->expects(self::once())
            ->method('save')
            ->with($configuration, true);

        return $repository;
    }
}
