<?php

namespace App\Tests\Unit\Listing;

use App\Service\Listing\QueryFilterParser;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class QueryFilterParserTest extends TestCase
{
    public function testItParsesAValidDateAtMidnight(): void
    {
        $date = (new QueryFilterParser())->date('2026-12-11');

        self::assertEquals(new \DateTimeImmutable('2026-12-11 00:00:00'), $date);
    }

    public function testItRejectsMalformedAndImpossibleDates(): void
    {
        $parser = new QueryFilterParser();

        self::assertNull($parser->date('11/12/2026'));
        self::assertNull($parser->date('2026-02-30'));
        self::assertNull($parser->date(''));
    }

    public function testItDefaultsPageToOneAndNeverReturnsLess(): void
    {
        $parser = new QueryFilterParser();

        self::assertSame(1, $parser->page(Request::create('/requests')));
        self::assertSame(3, $parser->page(Request::create('/requests?page=3')));
        self::assertSame(1, $parser->page(Request::create('/requests?page=0')));
        self::assertSame(1, $parser->page(Request::create('/requests?page=-2')));
    }
}
