<?php

namespace App\Tests\Unit;

use App\Enum\BodyFormatEnum;
use App\Service\CapturedRequest\RequestBodyFormatter;
use PHPUnit\Framework\TestCase;

final class RequestBodyFormatterTest extends TestCase
{
    private RequestBodyFormatter $formatter;

    protected function setUp(): void
    {
        $this->formatter = new RequestBodyFormatter();
    }

    public function testEmptyBody(): void
    {
        $body = $this->formatter->format('application/json', '');

        self::assertSame(BodyFormatEnum::EMPTY, $body->format);
    }

    public function testJsonBodyIsPrettyPrinted(): void
    {
        $body = $this->formatter->format('application/json; charset=utf-8', '{"order_id":12345,"currency":"EUR"}');

        self::assertSame(BodyFormatEnum::JSON, $body->format);
        self::assertSame("{\n    \"order_id\": 12345,\n    \"currency\": \"EUR\"\n}", $body->content);
    }

    public function testInvalidJsonIsKeptRaw(): void
    {
        $rawBody = '{ "order_id": 12345, "total": ';
        $body = $this->formatter->format('application/json', $rawBody);

        self::assertSame(BodyFormatEnum::INVALID, $body->format);
        self::assertSame($rawBody, $body->content);
    }

    public function testXmlBodyIsPrettyPrintedWithoutDeclaration(): void
    {
        $body = $this->formatter->format('application/xml', '<order><id>12345</id><total>150.50</total></order>');

        self::assertSame(BodyFormatEnum::XML, $body->format);
        self::assertSame("<order>\n  <id>12345</id>\n  <total>150.50</total>\n</order>\n", $body->content);
    }

    public function testFormBodyIsParsedIntoFields(): void
    {
        $body = $this->formatter->format('application/x-www-form-urlencoded', 'email=a%40b.com&plan=pro');

        self::assertSame(BodyFormatEnum::FORM, $body->format);
        self::assertSame(['email' => 'a@b.com', 'plan' => 'pro'], $body->fields);
    }

    public function testPlainTextBodyIsDisplayedAsText(): void
    {
        $body = $this->formatter->format('text/plain', 'Paiement confirmé #8841');

        self::assertSame(BodyFormatEnum::TEXT, $body->format);
        self::assertSame('Paiement confirmé #8841', $body->content);
    }

    public function testBinaryBodyIsNotDisplayedAsText(): void
    {
        $body = $this->formatter->format('application/octet-stream', "\x00\x01binary");

        self::assertSame(BodyFormatEnum::BINARY, $body->format);
        self::assertNull($body->content);
    }

    public function testUnknownBinaryContentIsDetectedFromControlCharacters(): void
    {
        $body = $this->formatter->format(null, "\x00\x01binary");

        self::assertSame(BodyFormatEnum::BINARY, $body->format);
    }
}
