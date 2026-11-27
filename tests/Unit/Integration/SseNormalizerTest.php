<?php

declare(strict_types=1);

namespace KaririCode\Sse\Tests\Unit\Integration;

use KaririCode\Sse\Exception\SseCode;
use KaririCode\Sse\Exception\UnsupportedRequestException;
use KaririCode\Sse\Integration\SseNormalizer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UriInterface;

#[CoversClass(SseNormalizer::class)]
final class SseNormalizerTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function eventStreamAccepts(): iterable
    {
        yield 'EventSource' => ['text/event-stream'];
        yield 'case-insensitive' => ['Text/Event-Stream'];
        yield 'with parameters' => ['text/event-stream; charset=utf-8'];
        yield 'among others' => ['text/html, text/event-stream;q=0.5'];
        yield 'spaces' => ['  text/event-stream  ;  q=0.9 '];
        yield 'one refused range, one accepted' => ['text/event-stream;q=0, text/event-stream'];
    }

    #[Test]
    #[DataProvider('eventStreamAccepts')]
    public function claimsRequestsThatAcceptTheEventStream(string $accept): void
    {
        self::assertTrue((new SseNormalizer())->canNormalize($this->request('/events', $accept)));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function otherAccepts(): iterable
    {
        yield 'none' => [''];
        yield 'json' => ['application/json'];
        yield 'any' => ['*/*'];
        yield 'any text' => ['text/*'];
        yield 'longer type' => ['text/event-streamx'];
        yield 'q=0' => ['text/event-stream;q=0'];
        yield 'q=0.0' => ['text/event-stream; q=0.0'];
        yield 'q=0.000' => ['text/event-stream;Q=0.000'];
    }

    #[Test]
    #[DataProvider('otherAccepts')]
    public function leavesOtherRequestsToOtherNormalizers(string $accept): void
    {
        $normalizer = new SseNormalizer();
        $request = $this->request('/events', $accept);

        self::assertFalse($normalizer->canNormalize($request));
        $this->expectExceptionObject(UnsupportedRequestException::notAnEventStreamRequest());
        $normalizer->normalize($request);
    }

    #[Test]
    public function aNonPsr7ObjectIsNeverClaimed(): void
    {
        $normalizer = new SseNormalizer();

        self::assertFalse($normalizer->canNormalize(new \stdClass()));

        try {
            $normalizer->normalize(new \stdClass());
            self::fail('not a PSR-7 request');
        } catch (UnsupportedRequestException $e) {
            self::assertSame(SseCode::UnsupportedRequest, $e->errorCode);
            self::assertSame(1630, $e->getCode());
        }
    }

    #[Test]
    public function mapsToThePseudoMethodAndThePath(): void
    {
        $request = $this->request('/events/sensors', 'text/event-stream');
        $normalized = (new SseNormalizer())->normalize($request);

        self::assertSame('SSE', SseNormalizer::METHOD);
        self::assertSame(['SSE', '/events/sensors'], [$normalized->method, $normalized->uri]);
        self::assertSame($request, $normalized->original);
    }

    #[Test]
    public function anEmptyPathIsTheRoot(): void
    {
        self::assertSame('/', (new SseNormalizer())->normalize($this->request('', 'text/event-stream'))->uri);
    }

    private function request(string $path, string $accept): ServerRequestInterface
    {
        $uri = self::createStub(UriInterface::class);
        $uri->method('getPath')->willReturn($path);

        $request = self::createStub(ServerRequestInterface::class);
        $request->method('getHeaderLine')->willReturnCallback(static fn(string $name): string => strtolower($name) === 'accept' ? $accept : '');
        $request->method('getUri')->willReturn($uri);

        return $request;
    }
}
