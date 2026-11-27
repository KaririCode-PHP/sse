<?php

declare(strict_types=1);

namespace KaririCode\Sse\Tests\Unit\Store;

use KaririCode\Sse\Event\SseEvent;
use KaririCode\Sse\Store\InMemoryEventStore;
use PHPUnit\Framework\TestCase;

final class InMemoryEventStoreTest extends TestCase
{
    // ── Append + Count ───────────────────────────────────────────────────

    public function testAppendAndCount(): void
    {
        $store = new InMemoryEventStore();

        $store->append(SseEvent::message('a')->withId('1'));
        $store->append(SseEvent::message('b')->withId('2'));

        self::assertSame(2, $store->count());
    }

    public function testAppendIgnoresEventsWithoutId(): void
    {
        $store = new InMemoryEventStore();

        $store->append(SseEvent::message('no id'));
        $store->append(SseEvent::message('also no id'));

        self::assertSame(0, $store->count());
    }

    public function testAppendMixedWithAndWithoutId(): void
    {
        $store = new InMemoryEventStore();

        $store->append(SseEvent::message('a')->withId('1'));
        $store->append(SseEvent::message('b')); // no id
        $store->append(SseEvent::message('c')->withId('3'));

        self::assertSame(2, $store->count());
    }

    // ── Since (Last-Event-ID Replay) ─────────────────────────────────────

    public function testSinceReturnsEventsAfterGivenId(): void
    {
        $store = new InMemoryEventStore();

        $store->append(SseEvent::message('a')->withId('1'));
        $store->append(SseEvent::message('b')->withId('2'));
        $store->append(SseEvent::message('c')->withId('3'));

        $result = $store->since('1');

        self::assertCount(2, $result);
        self::assertSame('2', $result[0]->id);
        self::assertSame('3', $result[1]->id);
    }

    public function testSinceLastIdReturnsEmpty(): void
    {
        $store = new InMemoryEventStore();

        $store->append(SseEvent::message('a')->withId('1'));
        $store->append(SseEvent::message('b')->withId('2'));

        $result = $store->since('2');
        self::assertCount(0, $result);
    }

    public function testSinceUnknownIdReturnsEmpty(): void
    {
        $store = new InMemoryEventStore();

        $store->append(SseEvent::message('a')->withId('1'));
        $store->append(SseEvent::message('b')->withId('2'));

        // Client is too far behind — ID evicted or never existed
        $result = $store->since('999');
        self::assertCount(0, $result);
    }

    public function testSinceFirstIdReturnsAllButFirst(): void
    {
        $store = new InMemoryEventStore();

        for ($i = 1; $i <= 5; $i++) {
            $store->append(SseEvent::message("msg{$i}")->withId((string) $i));
        }

        $result = $store->since('1');
        self::assertCount(4, $result);
        self::assertSame('2', $result[0]->id);
        self::assertSame('5', $result[3]->id);
    }

    // ── Ring Buffer Capacity ─────────────────────────────────────────────

    public function testCapacityEviction(): void
    {
        $store = new InMemoryEventStore(capacity: 3);

        for ($i = 1; $i <= 5; $i++) {
            $store->append(SseEvent::message("msg{$i}")->withId((string) $i));
        }

        // Only last 3 events remain
        self::assertSame(3, $store->count());

        // Oldest events evicted — ID "1" and "2" are gone
        $result = $store->since('2');
        self::assertCount(0, $result);

        // ID "3" is the oldest remaining
        $result = $store->since('3');
        self::assertCount(2, $result);
        self::assertSame('4', $result[0]->id);
        self::assertSame('5', $result[1]->id);
    }

    public function testCapacityOfOne(): void
    {
        $store = new InMemoryEventStore(capacity: 1);

        $store->append(SseEvent::message('a')->withId('1'));
        $store->append(SseEvent::message('b')->withId('2'));

        self::assertSame(1, $store->count());
        self::assertCount(0, $store->since('1')); // evicted
        self::assertCount(0, $store->since('2')); // exists but nothing after
    }

    // ── Clear ────────────────────────────────────────────────────────────

    public function testClear(): void
    {
        $store = new InMemoryEventStore();

        $store->append(SseEvent::message('a')->withId('1'));
        $store->append(SseEvent::message('b')->withId('2'));
        self::assertSame(2, $store->count());

        $store->clear();
        self::assertSame(0, $store->count());
        self::assertCount(0, $store->since('1'));
    }

    // ── Data Integrity ───────────────────────────────────────────────────

    public function testReplayedEventsPreserveAllFields(): void
    {
        $store = new InMemoryEventStore();

        $event = new SseEvent(
            data: '{"type":"alert"}',
            event: 'notification',
            id: '42',
            retry: 5000,
        );
        $store->append($event);
        $store->append(SseEvent::message('next')->withId('43'));

        $result = $store->since('42');
        self::assertCount(1, $result);
        self::assertSame('43', $result[0]->id);
        self::assertSame('next', $result[0]->data);
    }

    public function testEmptyStoreReturnsEmptyArray(): void
    {
        $store = new InMemoryEventStore();

        self::assertCount(0, $store->since('any'));
        self::assertSame(0, $store->count());
    }
}
