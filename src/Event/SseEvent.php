<?php

declare(strict_types=1);

namespace KaririCode\Sse\Event;

use KaririCode\Exception\Failure;
use KaririCode\Sse\Exception\InvalidEventIdException;
use KaririCode\Sse\Exception\InvalidEventTypeException;
use KaririCode\Sse\Exception\InvalidRetryException;

/**
 * One Server-Sent Event: a payload with an optional event type, id and
 * reconnection delay (WHATWG HTML §9.2). The wire format is line-based, so
 * a line break inside the id or the event type would end the field early
 * and let the rest of the value pose as another field; the constructor
 * refuses such values, and EventSerializer splits multi-line data into one
 * `data:` field per line. Withers return a new event, so one instance can go
 * to many emitters and to the store. failure() builds the error event that
 * ends a stream (ADR-006).
 *
 * ARFA 1.3: P1 (immutable state). Specification 4.8.1: Value Object, final
 * readonly, validated on construction.
 *
 * Preconditions: $id holds no CR, LF or NUL; $event holds no CR or LF;
 * $retry is zero or more milliseconds (InvalidEventException, 1600–1602).
 * $data may hold any text, line breaks included.
 *
 * Thread-safety: immutable; safe to share between fibers.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Sse\Event\SseEvent;
 *
 * $event = SseEvent::named('sensor.update', '{"celsius":21.5}')->withId('7')->withRetry(5000);
 *
 * assert($event->event === 'sensor.update' && $event->id === '7' && $event->retry === 5000);
 * assert(SseEvent::message('hello')->event === null);   // the browser's default "message" event
 * ```
 *
 * References: WHATWG HTML §9.2.6 (event stream interpretation); ADR-002,
 * ADR-006; KaririCode Specification ADR-001 (decision 5).
 *
 * @see https://html.spec.whatwg.org/multipage/server-sent-events.html#event-stream-interpretation
 *
 * @api
 */
final readonly class SseEvent
{
    /**
     * @param string      $data  payload; each line becomes one data field
     * @param string|null $event event type; null dispatches "message" on the client
     * @param string|null $id    event id, echoed back as Last-Event-ID on reconnection
     * @param int|null    $retry reconnection delay in milliseconds
     */
    public function __construct(
        public string $data,
        public ?string $event = null,
        public ?string $id = null,
        public ?int $retry = null,
    ) {
        if ($id !== null && strpbrk($id, "\r\n\0") !== false) {
            throw InvalidEventIdException::breaksTheStream();
        }

        if ($event !== null && strpbrk($event, "\r\n") !== false) {
            throw InvalidEventTypeException::breaksTheStream();
        }

        if ($retry !== null && $retry < 0) {
            throw InvalidRetryException::negative();
        }
    }

    /** An event the client dispatches as "message". */
    public static function message(string $data): self
    {
        return new self($data);
    }

    /** An event the client dispatches to listeners of $event. */
    public static function named(string $event, string $data): self
    {
        return new self($data, $event);
    }

    /**
     * The error event of a failure: type "error", data the failure as JSON
     * ({"code", "message", "reason", "errors", "retryAfterSeconds"}, the last
     * three only when the failure has them), and the failure's delay as the
     * reconnection time. Invalid UTF-8 in a text becomes U+FFFD.
     */
    public static function failure(Failure $failure): self
    {
        $error = ['code' => $failure->category->value, 'message' => $failure->message];

        if ($failure->code !== null) {
            $error['reason'] = $failure->code;
        }

        foreach ($failure->violations as $violation) {
            $error['errors'][] = ['field' => $violation->field, 'code' => $violation->code, 'message' => $violation->message];
        }

        if ($failure->retryAfterSeconds !== null) {
            $error['retryAfterSeconds'] = $failure->retryAfterSeconds;
        }

        return new self(
            data: json_encode($error, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
            event: 'error',
            retry: $failure->retryAfterSeconds === null ? null : $failure->retryAfterSeconds * 1000,
        );
    }

    public function withId(string $id): self
    {
        return new self(data: $this->data, event: $this->event, id: $id, retry: $this->retry);
    }

    public function withRetry(int $milliseconds): self
    {
        return new self(data: $this->data, event: $this->event, id: $this->id, retry: $milliseconds);
    }
}
