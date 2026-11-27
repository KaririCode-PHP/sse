<?php

declare(strict_types=1);

namespace KaririCode\Sse\Contract;

use KaririCode\Sse\Event\SseEvent;

/**
 * Stores emitted events for Last-Event-ID reconnection replay.
 *
 * ARFA 1.3 P1: events stored are immutable {@see SseEvent} objects.
 *
 * Spec V4.0 §1.3: interface without "Interface" suffix.
 *
 * WHATWG §9.2.4: when an EventSource reconnects, the browser sends
 * Last-Event-ID in the request header. The server can replay events
 * since that ID so the client catches up without data loss.
 *
 * Implementations may be in-memory (bounded ring buffer), Redis-backed,
 * or database-backed depending on durability requirements.
 *
 * @see https://html.spec.whatwg.org/multipage/server-sent-events.html#the-last-event-id-header
 */
interface EventStore
{
    public function append(SseEvent $event): void;

    /**
     * Returns all events after the given ID (exclusive).
     *
     * @return list<SseEvent>
     */
    public function since(string $lastEventId): array;

    public function clear(): void;

    public function count(): int;
}
