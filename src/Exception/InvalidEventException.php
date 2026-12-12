<?php

declare(strict_types=1);

namespace KaririCode\Sse\Exception;

use KaririCode\Exception\ValidationException;

/**
 * An SseEvent field holds a character that would split the event on the
 * wire. A line break in the id or the event type ends that field early,
 * and whatever follows it would reach the client as a new field: an event
 * type it did not send, or a forged id (WHATWG HTML §9.2.6). A NUL makes
 * browsers ignore the id. The constructor of SseEvent refuses such values,
 * so no serialized frame can carry them.
 *
 * Preconditions: messages name the field, never its value, which may come
 * from a user (errata E-047).
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     try {
 *         $event = SseEvent::named($type, $payload);
 *     } catch (InvalidEventException) {
 *         $event = SseEvent::message($payload);
 *     }
 *
 * References: KaririCode Spec V4.3.3 §8.4 and §20.1; ADR-002; ADR-003.
 *
 * @see https://html.spec.whatwg.org/multipage/server-sent-events.html#event-stream-interpretation
 *
 * @api
 */
final class InvalidEventException extends ValidationException
{
    public static function idBreaksTheStream(): self
    {
        return new self(SseCode::InvalidEventId, 'The event id contains a line break or a NUL character.');
    }

    public static function typeBreaksTheStream(): self
    {
        return new self(SseCode::InvalidEventType, 'The event type contains a line break.');
    }

    public static function negativeRetry(): self
    {
        return new self(SseCode::InvalidRetry, 'The retry delay must be zero or more milliseconds.');
    }
}
