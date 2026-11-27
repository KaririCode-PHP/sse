<?php

declare(strict_types=1);

namespace KaririCode\Sse\Event;

/**
 * Immutable Server-Sent Event per WHATWG HTML Living Standard §9.2.
 *
 * ARFA 1.3 P1 (Immutable State Transformation): readonly class.
 * Wither methods (withId, withRetry) return new instances — the
 * original event is never mutated, enabling safe reuse across
 * multiple emitters or store operations.
 *
 * Spec V4.0: final readonly with static factories.
 *
 * SSE wire format (text/event-stream):
 *   event: <type>\n
 *   id: <id>\n
 *   retry: <ms>\n
 *   data: <line1>\n
 *   data: <line2>\n
 *   \n
 *
 * The empty line (\n\n) terminates the event. Multi-line data
 * is split across multiple "data:" fields, joined by \n on the
 * client side (WHATWG §9.2.6 step 3).
 *
 * @see https://html.spec.whatwg.org/multipage/server-sent-events.html#event-stream-interpretation
 */
final readonly class SseEvent
{
    /**
     * @param string      $data  Event payload (may contain newlines)
     * @param string|null $event Event type (null = "message" on client)
     * @param string|null $id    Event ID for Last-Event-ID reconnection
     * @param int|null    $retry Reconnection delay in milliseconds
     */
    public function __construct(
        public string $data,
        public ?string $event = null,
        public ?string $id = null,
        public ?int $retry = null,
    ) {
    }

    public static function message(string $data): self
    {
        return new self($data);
    }

    public static function named(string $event, string $data): self
    {
        return new self($data, $event);
    }

    public function withId(string $id): self
    {
        return new self($this->data, $this->event, $id, $this->retry);
    }

    public function withRetry(int $milliseconds): self
    {
        return new self($this->data, $this->event, $this->id, $milliseconds);
    }
}
