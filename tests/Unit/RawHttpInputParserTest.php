<?php

namespace App\Tests\Unit;

use App\Service\CapturedRequest\RawHttpInputParser;
use PHPUnit\Framework\TestCase;

final class RawHttpInputParserTest extends TestCase
{
    private RawHttpInputParser $parser;

    protected function setUp(): void
    {
        $this->parser = new RawHttpInputParser();
    }

    public function testHeadersAreParsedAndTrimmed(): void
    {
        $headers = $this->parser->parseHeaders("Content-Type: application/json\nX-Event: order.created\nX-Multi: first\nX-Multi: second");

        self::assertSame([
            'Content-Type' => ['application/json'],
            'X-Event' => ['order.created'],
            'X-Multi' => ['first', 'second'],
        ], $headers);
    }

    public function testMalformedHeaderLineIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Utilisez le format Nom: valeur');

        $this->parser->parseHeaders('Header sans valeur');
    }

    public function testHeaderNameIsValidated(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Nom de header invalide');

        $this->parser->parseHeaders('Header avec espace: value');
    }

    public function testQueryParametersAreParsed(): void
    {
        self::assertSame(
            ['source' => 'test', 'page' => '1'],
            $this->parser->parseQueryParameters('?source=test&page=1'),
        );
        self::assertSame([], $this->parser->parseQueryParameters(''));
    }

    public function testReplayHeadersExcludeHopByHopHeaders(): void
    {
        $headers = $this->parser->filterReplayHeaders([
            'Host' => ['example.test'],
            'Content-Length' => ['42'],
            'Connection' => ['keep-alive'],
            'Content-Type' => ['application/json'],
            'X-Event' => ['order.created'],
        ]);

        self::assertSame([
            'Content-Type' => ['application/json'],
            'X-Event' => ['order.created'],
        ], $headers);
    }

    public function testHeadersAreConvertedToServerVariables(): void
    {
        $serverHeaders = $this->parser->toServerHeaders([
            'Content-Type' => ['application/json'],
            'X-Event' => ['order.created'],
        ]);

        self::assertSame([
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_EVENT' => 'order.created',
        ], $serverHeaders);
    }
}
