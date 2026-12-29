<?php

declare(strict_types=1);

namespace KaririCode\Sse\Core\Store;

use KaririCode\Sse\Contract\EventStore;
use KaririCode\Sse\Event\SseEvent;
use KaririCode\Sse\Exception\InvalidCapacityException;

/**
 * Keeps the last $capacity events that carry an id, in one PHP process, for
 * Last-Event-ID replay. Older events drop out as new ones arrive. since()
 * looks the id up from the newest event backwards, so when an id repeats,
 * replay starts after its latest occurrence and the client receives no event
 * twice. Events without an id, or with the empty id that resets the client's
 * last event id, cannot be replayed and are not stored.
 *
 * ARFA 1.3: P1 (stores immutable SseEvent objects). Specification 4.8.1: final
 * class, bounded by a capacity checked on construction.
 *
 * Preconditions: $capacity is at least 1 (InvalidConfigurationException,
 * 1611). The process must outlive the request: under php-fpm, and with
 * several server processes, use a shared store (Redis, a database) behind the
 * same EventStore contract.
 *
 * Thread-safety: not shared between processes; within one, use it from
 * fibers that do not interleave append() with since().
 *
 * Side effects: append() and clear() change the buffer.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Sse\Core\Store\InMemoryEventStore;
 * use KaririCode\Sse\Event\SseEvent;
 *
 * $store = new InMemoryEventStore(capacity: 500);
 * $store->append(SseEvent::message('a')->withId('1'));
 * $store->append(SseEvent::message('b')->withId('2'));
 *
 * assert(count($store) === 2);
 * assert($store->since('1')[0]->data === 'b');
 * assert($store->since('2') === []);     // nothing missed
 * assert($store->since('0') === null);   // too old, or never stored
 * ```
 *
 * References: WHATWG HTML §9.2.4; ADR-005.
 *
 * @see https://html.spec.whatwg.org/multipage/server-sent-events.html#the-last-event-id-header
 *
 * @api
 */
final class InMemoryEventStore implements EventStore
{
    /** @var list<SseEvent> */
    private array $events = [];

    public function __construct(
        private readonly int $capacity = 1000,
    ) {
        if ($capacity < 1) {
            throw InvalidCapacityException::belowOne();
        }
    }

    #[\Override]
    public function append(SseEvent $event): void
    {
        if ($event->id === null || $event->id === '') {
            return;
        }

        $this->events[] = $event;

        if (count($this->events) > $this->capacity) {
            $this->events = array_slice($this->events, -$this->capacity);
        }
    }

    #[\Override]
    public function since(string $lastEventId): ?array
    {
        for ($index = count($this->events) - 1; $index >= 0; --$index) {
            if ($this->events[$index]->id === $lastEventId) {
                return array_slice($this->events, $index + 1);
            }
        }

        return null;
    }

    #[\Override]
    public function clear(): void
    {
        $this->events = [];
    }

    #[\Override]
    public function count(): int
    {
        return count($this->events);
    }
}
