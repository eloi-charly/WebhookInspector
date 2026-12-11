<?php

namespace App\Tests\Unit\Enum;

use App\Enum\HttpMethodEnum;
use PHPUnit\Framework\TestCase;

final class HttpMethodEnumTest extends TestCase
{
    public function testItNormalizesCaseAndWhitespaceFromQueryValue(): void
    {
        self::assertSame(HttpMethodEnum::POST, HttpMethodEnum::fromQueryValue(' post '));
        self::assertSame(HttpMethodEnum::GET, HttpMethodEnum::fromQueryValue('get'));
    }

    public function testItRejectsUnknownMethods(): void
    {
        self::assertNull(HttpMethodEnum::fromQueryValue('BREW'));
        self::assertNull(HttpMethodEnum::fromQueryValue(''));
    }

    public function testValuesReturnsEveryMethodAsString(): void
    {
        self::assertSame(
            ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS', 'HEAD'],
            HttpMethodEnum::values(),
        );
    }
}
