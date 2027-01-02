<?php

declare(strict_types=1);

namespace KaririCode\Sse\Event;

/**
 * Writes SseEvent objects and keep-alive comments in the text/event-stream
 * format. A client ends a line at CR LF, at a lone LF and at a lone CR, so
 * data and comment text are split at all three: a CR left inside a data
 * line would reach the client as a line of its own, and could carry a field
 * such as `event:` the server never meant to send.
 *
 * ARFA 1.3: P2 (a pure stage of the emit pipeline: event in, frame out).
 * Specification 4.8.1: stateless service, final.
 *
 * Preconditions: the event was validated by its constructor, so id and
 * event type hold no line break (ADR-002).
 *
 * Thread-safety: stateless; safe to share between fibers.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Sse\Event\EventSerializer;
 * use KaririCode\Sse\Event\SseEvent;
 *
 * $serializer = new EventSerializer();
 *
 * assert($serializer->serialize(SseEvent::named('tick', "a\r\nb")) === "event: tick\ndata: a\ndata: b\n\n");
 * assert($serializer->comment('keep-alive') === ": keep-alive\n\n");
 * ```
 *
 * References: WHATWG HTML §9.2.5 (event stream format) and §9.2.6;
 * ADR-002.
 *
 * @see https://html.spec.whatwg.org/multipage/server-sent-events.html#parsing-an-event-stream
 *
 * @api
 */
final class EventSerializer
{
    /**
     * One event, fields in the order id, event, retry, data (the standard
     * sets no order). The frame ends with the blank line that dispatches it.
     */
    public function serialize(SseEvent $event): string
    {
        $frame = '';

        if ($event->id !== null) {
            $frame .= 'id: ' . $event->id . "\n";
        }

        if ($event->event !== null) {
            $frame .= 'event: ' . $event->event . "\n";
        }

        if ($event->retry !== null) {
            $frame .= 'retry: ' . $event->retry . "\n";
        }

        foreach (self::lines($event->data) as $line) {
            $frame .= 'data: ' . $line . "\n";
        }

        return $frame . "\n";
    }

    /**
     * A comment, which the client ignores; proxies see traffic, so an idle
     * stream is not closed for inactivity. Each line of $text gets its own
     * colon.
     */
    public function comment(string $text = ''): string
    {
        $frame = '';

        foreach (self::lines($text) as $line) {
            $frame .= ': ' . $line . "\n";
        }

        return $frame . "\n";
    }

    /**
     * The lines of a text, split without PCRE: no setting of php.ini can make
     * this fail, and an unsplit text could forge a field (ADR-002).
     *
     * @return list<string>
     */
    private static function lines(string $text): array
    {
        return explode("\n", str_replace(["\r\n", "\r"], "\n", $text));
    }
}
