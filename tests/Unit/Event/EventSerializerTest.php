<?php

declare(strict_types=1);

namespace KaririCode\Sse\Tests\Unit\Event;

use KaririCode\Sse\Event\EventSerializer;
use KaririCode\Sse\Event\SseEvent;
use PHPUnit\Framework\TestCase;

final class EventSerializerTest extends TestCase
{
    private EventSerializer $serializer;

    protected function setUp(): void
    {
        $this->serializer = new EventSerializer();
    }

    // ── Data-only Events ─────────────────────────────────────────────────

    public function testSimpleDataEvent(): void
    {
        $event = SseEvent::message('Hello');
        $wire = $this->serializer->serialize($event);

        self::assertSame("data: Hello\n\n", $wire);
    }

    public function testEmptyDataEvent(): void
    {
        $event = SseEvent::message('');
        $wire = $this->serializer->serialize($event);

        self::assertSame("data: \n\n", $wire);
    }

    public function testMultiLineDataSplitsIntoMultipleFields(): void
    {
        $event = SseEvent::message("line1\nline2\nline3");
        $wire = $this->serializer->serialize($event);

        $expected = "data: line1\n"
            . "data: line2\n"
            . "data: line3\n"
            . "\n";

        self::assertSame($expected, $wire);
    }

    // ── Named Events ─────────────────────────────────────────────────────

    public function testNamedEvent(): void
    {
        $event = SseEvent::named('notification', '{"type":"info"}');
        $wire = $this->serializer->serialize($event);

        $expected = "event: notification\n"
            . "data: {\"type\":\"info\"}\n"
            . "\n";

        self::assertSame($expected, $wire);
    }

    // ── Event with ID ────────────────────────────────────────────────────

    public function testEventWithId(): void
    {
        $event = SseEvent::message('payload')->withId('42');
        $wire = $this->serializer->serialize($event);

        $expected = "id: 42\n"
            . "data: payload\n"
            . "\n";

        self::assertSame($expected, $wire);
    }

    // ── Event with Retry ─────────────────────────────────────────────────

    public function testEventWithRetry(): void
    {
        $event = SseEvent::message('data')->withRetry(5000);
        $wire = $this->serializer->serialize($event);

        $expected = "retry: 5000\n"
            . "data: data\n"
            . "\n";

        self::assertSame($expected, $wire);
    }

    // ── Full Event (all fields) ──────────────────────────────────────────

    public function testFullEvent(): void
    {
        $event = new SseEvent(
            data: 'payload',
            event: 'update',
            id: '99',
            retry: 3000,
        );

        $wire = $this->serializer->serialize($event);

        // Field order: id → event → retry → data
        $expected = "id: 99\n"
            . "event: update\n"
            . "retry: 3000\n"
            . "data: payload\n"
            . "\n";

        self::assertSame($expected, $wire);
    }

    public function testFullEventMultiLineData(): void
    {
        $event = new SseEvent(
            data: "first\nsecond",
            event: 'batch',
            id: '7',
        );

        $wire = $this->serializer->serialize($event);

        $expected = "id: 7\n"
            . "event: batch\n"
            . "data: first\n"
            . "data: second\n"
            . "\n";

        self::assertSame($expected, $wire);
    }

    // ── Comments ─────────────────────────────────────────────────────────

    public function testComment(): void
    {
        $wire = $this->serializer->comment('ping');
        self::assertSame(": ping\n\n", $wire);
    }

    public function testEmptyComment(): void
    {
        $wire = $this->serializer->comment();
        self::assertSame(": \n\n", $wire);
    }

    // ── Event Termination ────────────────────────────────────────────────

    public function testAllEventsEndWithDoubleNewline(): void
    {
        $events = [
            SseEvent::message('simple'),
            SseEvent::named('type', 'data'),
            SseEvent::message("multi\nline"),
            new SseEvent('full', 'evt', '1', 1000),
        ];

        foreach ($events as $event) {
            $wire = $this->serializer->serialize($event);
            self::assertStringEndsWith("\n\n", $wire, "Event must end with \\n\\n");
        }
    }

    // ── JSON Data ────────────────────────────────────────────────────────

    public function testJsonPayloadPreservedVerbatim(): void
    {
        $json = '{"users":[{"name":"Alice"},{"name":"Bob"}]}';
        $event = SseEvent::named('data', $json);
        $wire = $this->serializer->serialize($event);

        self::assertStringContainsString("data: {$json}", $wire);
    }
}
