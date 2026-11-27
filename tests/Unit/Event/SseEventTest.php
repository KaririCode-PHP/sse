<?php

declare(strict_types=1);

namespace KaririCode\Sse\Tests\Unit\Event;

use KaririCode\Sse\Event\SseEvent;
use PHPUnit\Framework\TestCase;

final class SseEventTest extends TestCase
{
    // ── Constructor ──────────────────────────────────────────────────────

    public function testConstructorWithAllFields(): void
    {
        $event = new SseEvent(
            data: 'payload',
            event: 'update',
            id: '42',
            retry: 5000,
        );

        self::assertSame('payload', $event->data);
        self::assertSame('update', $event->event);
        self::assertSame('42', $event->id);
        self::assertSame(5000, $event->retry);
    }

    public function testConstructorDefaults(): void
    {
        $event = new SseEvent('data only');

        self::assertSame('data only', $event->data);
        self::assertNull($event->event);
        self::assertNull($event->id);
        self::assertNull($event->retry);
    }

    // ── Static Factories ─────────────────────────────────────────────────

    public function testMessageFactory(): void
    {
        $event = SseEvent::message('Hello');

        self::assertSame('Hello', $event->data);
        self::assertNull($event->event);
    }

    public function testNamedFactory(): void
    {
        $event = SseEvent::named('notification', '{"type":"info"}');

        self::assertSame('notification', $event->event);
        self::assertSame('{"type":"info"}', $event->data);
    }

    // ── With Methods (Immutable Copy) ────────────────────────────────────

    public function testWithIdReturnsNewInstance(): void
    {
        $original = SseEvent::message('data');
        $withId = $original->withId('100');

        self::assertNull($original->id);
        self::assertSame('100', $withId->id);
        self::assertSame('data', $withId->data);
        self::assertNotSame($original, $withId);
    }

    public function testWithRetryReturnsNewInstance(): void
    {
        $original = SseEvent::message('data');
        $withRetry = $original->withRetry(5000);

        self::assertNull($original->retry);
        self::assertSame(5000, $withRetry->retry);
        self::assertSame('data', $withRetry->data);
        self::assertNotSame($original, $withRetry);
    }

    public function testChainedWithMethods(): void
    {
        $event = SseEvent::named('tick', 'heartbeat')
            ->withId('99')
            ->withRetry(3000);

        self::assertSame('tick', $event->event);
        self::assertSame('heartbeat', $event->data);
        self::assertSame('99', $event->id);
        self::assertSame(3000, $event->retry);
    }

    // ── Readonly Verification ────────────────────────────────────────────

    public function testReadonlyProperties(): void
    {
        $event = SseEvent::message('immutable');

        $ref = new \ReflectionProperty($event, 'data');
        self::assertTrue($ref->isReadOnly());

        $ref = new \ReflectionProperty($event, 'event');
        self::assertTrue($ref->isReadOnly());
    }

    // ── Edge Cases ───────────────────────────────────────────────────────

    public function testEmptyData(): void
    {
        $event = SseEvent::message('');
        self::assertSame('', $event->data);
    }

    public function testMultiLineData(): void
    {
        $event = SseEvent::message("line1\nline2\nline3");
        self::assertSame("line1\nline2\nline3", $event->data);
    }

    public function testJsonData(): void
    {
        $json = '{"user":"alice","action":"login"}';
        $event = SseEvent::named('auth', $json);
        self::assertSame($json, $event->data);
    }
}
