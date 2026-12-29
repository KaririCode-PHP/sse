<?php

declare(strict_types=1);

namespace KaririCode\Sse\Contract;

use KaririCode\Sse\Event\SseEvent;

/**
 * Keeps emitted events so a reconnecting client can catch up. A browser
 * that reconnects sends the id of the last event it received in the
 * Last-Event-ID header (WHATWG HTML §9.2.4); since() answers with the events
 * stored after it. When the store no longer holds that id — it was never
 * stored, or newer events pushed it out — since() returns null, so the
 * server can tell "nothing missed" (an empty list) from "too far behind to
 * replay" and send the full state instead.
 *
 * ARFA 1.3: P1 (stores immutable SseEvent objects). Specification 4.8.1: interface
 * without the "Interface" suffix (§16.3); count() through \Countable.
 *
 * Preconditions: only events with a non-empty id can be replayed; stores
 * may ignore the others.
 *
 * Thread-safety: implementations decide; InMemoryEventStore belongs to one
 * process, while a Redis or database store can serve many.
 *
 * Side effects: append() and clear() change the store.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Sse\Core\Store\InMemoryEventStore;
 * use KaririCode\Sse\Event\SseEvent;
 *
 * $store = new InMemoryEventStore(capacity: 2);
 * foreach (['1', '2', '3'] as $id) {
 *     $store->append(SseEvent::message("order {$id}")->withId($id));
 * }
 *
 * $missed = $store->since('2');   // the Last-Event-ID the browser sent back
 * assert($missed !== null && $missed[0]->data === 'order 3');
 * assert($store->since('1') === null);   // already dropped: send a full snapshot instead
 * ```
 *
 * References: WHATWG HTML §9.2.4 (Last-Event-ID); ADR-005.
 *
 * @see https://html.spec.whatwg.org/multipage/server-sent-events.html#the-last-event-id-header
 *
 * @api
 */
interface EventStore extends \Countable
{
    public function append(SseEvent $event): void;

    /**
     * @return list<SseEvent>|null the events stored after $lastEventId, oldest
     *                             first; null when the store does not hold that id
     */
    public function since(string $lastEventId): ?array;

    public function clear(): void;
}
