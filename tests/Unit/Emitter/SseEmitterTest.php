<?php

declare(strict_types=1);

namespace KaririCode\Sse\Tests\Unit\Emitter;

use KaririCode\Sse\Emitter\SseEmitter;
use KaririCode\Sse\Event\SseEvent;
use KaririCode\Sse\Exception\SseException;
use PHPUnit\Framework\TestCase;

final class SseEmitterTest extends TestCase
{
    private string $tmpFile;

    /** @var resource */
    private $stream;

    protected function setUp(): void
    {
        $this->tmpFile = tempnam(sys_get_temp_dir(), 'sse_');
        $this->stream = fopen($this->tmpFile, 'w+');
    }

    protected function tearDown(): void
    {
        if (is_resource($this->stream)) {
            fclose($this->stream);
        }
        @unlink($this->tmpFile);
    }

    private function createEmitter(int $retry = 3000): SseEmitter
    {
        return new SseEmitter(retryMilliseconds: $retry, output: $this->stream);
    }

    private function readOutput(): string
    {
        rewind($this->stream);
        return stream_get_contents($this->stream);
    }

    // ── Start ────────────────────────────────────────────────────────────

    public function testStartWritesRetryDirective(): void
    {
        $emitter = $this->createEmitter(5000);
        $emitter->start();

        self::assertSame("retry: 5000\n\n", $this->readOutput());
    }

    public function testStartIdempotent(): void
    {
        $emitter = $this->createEmitter();
        $emitter->start();
        $emitter->start();

        // Only one retry directive
        self::assertSame(1, substr_count($this->readOutput(), 'retry:'));
    }

    // ── Emit ─────────────────────────────────────────────────────────────

    public function testEmitSimpleEvent(): void
    {
        $emitter = $this->createEmitter();
        $emitter->start();
        $emitter->emit(SseEvent::message('Hello'));

        $output = $this->readOutput();
        self::assertStringContainsString("data: Hello\n\n", $output);
    }

    public function testEmitNamedEvent(): void
    {
        $emitter = $this->createEmitter();
        $emitter->start();
        $emitter->emit(SseEvent::named('notification', '{"type":"info"}'));

        $output = $this->readOutput();
        self::assertStringContainsString("event: notification\n", $output);
        self::assertStringContainsString('data: {"type":"info"}', $output);
    }

    public function testEmitEventWithAllFields(): void
    {
        $emitter = $this->createEmitter();
        $emitter->start();

        $event = new SseEvent(
            data: 'payload',
            event: 'update',
            id: '42',
            retry: 1000,
        );
        $emitter->emit($event);

        $output = $this->readOutput();
        self::assertStringContainsString("id: 42\n", $output);
        self::assertStringContainsString("event: update\n", $output);
        self::assertStringContainsString("retry: 1000\n", $output);
        self::assertStringContainsString("data: payload\n", $output);
    }

    public function testEmitMultipleEvents(): void
    {
        $emitter = $this->createEmitter();
        $emitter->start();
        $emitter->emit(SseEvent::message('first'));
        $emitter->emit(SseEvent::message('second'));

        $output = $this->readOutput();
        self::assertStringContainsString("data: first\n\n", $output);
        self::assertStringContainsString("data: second\n\n", $output);
    }

    public function testEmitAutoStartsIfNotStarted(): void
    {
        $emitter = $this->createEmitter();
        // No explicit start()
        $emitter->emit(SseEvent::message('auto'));

        $output = $this->readOutput();
        self::assertStringContainsString('retry:', $output);
        self::assertStringContainsString("data: auto\n\n", $output);
    }

    public function testEmitMultiLineData(): void
    {
        $emitter = $this->createEmitter();
        $emitter->start();
        $emitter->emit(SseEvent::message("line1\nline2\nline3"));

        $output = $this->readOutput();
        self::assertStringContainsString("data: line1\ndata: line2\ndata: line3\n\n", $output);
    }

    // ── Ping ─────────────────────────────────────────────────────────────

    public function testPingSendsComment(): void
    {
        $emitter = $this->createEmitter();
        $emitter->start();
        $emitter->ping();

        $output = $this->readOutput();
        self::assertStringContainsString(": ping\n\n", $output);
    }

    // ── Connection State ─────────────────────────────────────────────────

    public function testIsConnectedAfterStart(): void
    {
        $emitter = $this->createEmitter();
        $emitter->start();

        self::assertTrue($emitter->isConnected());
    }

    public function testIsConnectedFalseBeforeStart(): void
    {
        $emitter = $this->createEmitter();

        self::assertFalse($emitter->isConnected());
    }

    public function testIsConnectedFalseAfterClose(): void
    {
        $emitter = $this->createEmitter();
        $emitter->start();
        $emitter->close();

        self::assertFalse($emitter->isConnected());
    }

    // ── Close ────────────────────────────────────────────────────────────

    public function testCloseIdempotent(): void
    {
        $emitter = $this->createEmitter();
        $emitter->start();
        $emitter->close();
        $emitter->close(); // Should not throw

        self::assertFalse($emitter->isConnected());
    }

    public function testEmitAfterCloseThrows(): void
    {
        $emitter = $this->createEmitter();
        $emitter->start();
        $emitter->close();

        $this->expectException(SseException::class);
        $emitter->emit(SseEvent::message('oops'));
    }

    // ── Custom Retry ─────────────────────────────────────────────────────

    public function testCustomRetryInterval(): void
    {
        $emitter = $this->createEmitter(10000);
        $emitter->start();

        $output = $this->readOutput();
        self::assertStringContainsString("retry: 10000\n\n", $output);
    }
}
