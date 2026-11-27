<?php

declare(strict_types=1);

namespace KaririCode\Sse\Tests\Unit\Integration;

use KaririCode\Sse\Integration\SseNormalizer;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UriInterface;

final class SseNormalizerTest extends TestCase
{
    private SseNormalizer $normalizer;

    protected function setUp(): void
    {
        $this->normalizer = new SseNormalizer();
    }

    // ── canNormalize ─────────────────────────────────────────────────────

    public function testCanNormalizeSseRequest(): void
    {
        $request = $this->createStubRequest('GET', '/events', 'text/event-stream');

        self::assertTrue($this->normalizer->canNormalize($request));
    }

    public function testCannotNormalizeNonSseRequest(): void
    {
        $request = $this->createStubRequest('GET', '/api/users', 'application/json');

        self::assertFalse($this->normalizer->canNormalize($request));
    }

    public function testCannotNormalizeEmptyAcceptHeader(): void
    {
        $request = $this->createStubRequest('GET', '/events', '');

        self::assertFalse($this->normalizer->canNormalize($request));
    }

    public function testCannotNormalizeOtherObjects(): void
    {
        self::assertFalse($this->normalizer->canNormalize(new \stdClass()));
    }

    public function testCanNormalizeSseWithMixedAcceptTypes(): void
    {
        $request = $this->createStubRequest(
            'GET',
            '/feed',
            'text/event-stream, text/html',
        );

        self::assertTrue($this->normalizer->canNormalize($request));
    }

    // ── normalize ────────────────────────────────────────────────────────

    public function testSseRequestNormalizesToSseMethod(): void
    {
        $request = $this->createStubRequest('GET', '/events/live', 'text/event-stream');

        $normalized = $this->normalizer->normalize($request);

        self::assertSame('SSE', $normalized->method);
        self::assertSame('/events/live', $normalized->uri);
    }

    public function testPostWithSseAcceptStillNormalizesToSse(): void
    {
        $request = $this->createStubRequest('POST', '/subscribe', 'text/event-stream');

        $normalized = $this->normalizer->normalize($request);
        self::assertSame('SSE', $normalized->method);
    }

    // ── URI Normalization ────────────────────────────────────────────────

    public function testEmptyPathDefaultsToSlash(): void
    {
        $request = $this->createStubRequest('GET', '', 'text/event-stream');

        $normalized = $this->normalizer->normalize($request);
        self::assertSame('/', $normalized->uri);
    }

    public function testPathWithParametersPreserved(): void
    {
        $request = $this->createStubRequest(
            'GET',
            '/events/stocks/AAPL',
            'text/event-stream',
        );

        $normalized = $this->normalizer->normalize($request);
        self::assertSame('/events/stocks/AAPL', $normalized->uri);
    }

    // ── Original Preserved ───────────────────────────────────────────────

    public function testOriginalRequestPreserved(): void
    {
        $request = $this->createStubRequest('GET', '/events', 'text/event-stream');

        $normalized = $this->normalizer->normalize($request);
        self::assertSame($request, $normalized->original);
    }

    // ── No Accept Header ─────────────────────────────────────────────────

    public function testMissingAcceptHeaderDefaultsToHttpMethod(): void
    {
        $request = $this->createStubRequest('GET', '/events', '');

        $normalized = $this->normalizer->normalize($request);
        self::assertSame('GET', $normalized->method);
    }

    // ── Helper ───────────────────────────────────────────────────────────

    private function createStubRequest(
        string $method,
        string $path,
        string $accept,
    ): ServerRequestInterface {
        $uri = $this->createMock(UriInterface::class);
        $uri->method('getPath')->willReturn($path);

        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getMethod')->willReturn($method);
        $request->method('getUri')->willReturn($uri);
        $request->method('getHeaderLine')
            ->with('Accept')
            ->willReturn($accept);

        return $request;
    }
}
