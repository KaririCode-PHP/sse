<?php

declare(strict_types=1);

namespace KaririCode\Sse\Store;

use KaririCode\Sse\Contract\EventStore;
use KaririCode\Sse\Event\SseEvent;

/**
 * Bounded in-memory event store for Last-Event-ID replay (WHATWG §9.2.4).
 *
 * ARFA 1.3 P1: stores immutable {@see SseEvent} objects.
 *
 * Spec V4.0: final class, configurable capacity.
 *
 * Maintains a ring buffer of the last N events. When a client
 * reconnects with Last-Event-ID, since() returns all events after
 * that ID so the client catches up without data loss.
 *
 * Only events with a non-null ID are stored — events without an ID
 * cannot be replayed (WHATWG §9.2.4: "if the event has no ID, it
 * cannot be used for reconnection").
 *
 * For production use with multiple server processes, replace with a
 * Redis- or database-backed implementation via the {@see EventStore}
 * contract.
 *
 * @see https://html.spec.whatwg.org/multipage/server-sent-events.html#the-last-event-id-header
 */
final class InMemoryEventStore implements EventStore
{
    /** @var list<SseEvent> */
    private array $buffer = [];

    public function __construct(
        private readonly int $capacity = 1000,
    ) {
    }

    public function append(SseEvent $event): void
    {
        // Events without an ID cannot be replayed (WHATWG §9.2.4)
        if ($event->id === null) {
            return;
        }

        $this->buffer[] = $event;

        if (count($this->buffer) > $this->capacity) {
            $this->buffer = array_slice($this->buffer, -$this->capacity);
        }
    }

    public function since(string $lastEventId): array
    {
        $found = false;
        $result = [];

        foreach ($this->buffer as $event) {
            if ($found) {
                $result[] = $event;
                continue;
            }

            if ($event->id === $lastEventId) {
                $found = true;
            }
        }

        // If ID not found, client is too far behind — return empty
        // so caller can decide whether to send full state or error
        return $result;
    }

    public function clear(): void
    {
        $this->buffer = [];
    }

    public function count(): int
    {
        return count($this->buffer);
    }
}
