<?php

declare(strict_types=1);

namespace KaririCode\Sse\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * The emitter or the event store was built with a value it cannot work
 * with: a negative reconnection delay, a store that could hold no event,
 * or an output that is not an open stream. These are wiring errors, found
 * when the object is built rather than on the first event.
 *
 * Preconditions: none; messages name the argument, not its value.
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     $emitter = new SseEmitter(retryMilliseconds: 5000);  // fine
 *     new InMemoryEventStore(capacity: 0);                  // throws, 1611
 *
 * References: KaririCode Spec V4.3.3 §8.4; ADR-003.
 *
 * @see https://html.spec.whatwg.org/multipage/server-sent-events.html#concept-event-stream-reconnection-time
 *
 * @api
 */
final class InvalidConfigurationException extends ConfigurationException
{
    public static function negativeRetryInterval(): self
    {
        return new self(SseCode::InvalidRetryInterval, 'The emitter reconnection delay must be zero or more milliseconds.');
    }

    public static function capacityBelowOne(): self
    {
        return new self(SseCode::InvalidCapacity, 'The event store capacity must be at least 1.');
    }

    public static function outputIsNotAStream(): self
    {
        return new self(SseCode::InvalidOutput, 'The emitter output must be an open stream resource.');
    }
}
