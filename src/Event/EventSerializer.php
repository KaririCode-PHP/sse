<?php

declare(strict_types=1);

namespace KaririCode\Sse\Event;

/**
 * Serializes {@see SseEvent} objects into text/event-stream wire format.
 *
 * ARFA 1.3 P2 (Reactive Flow Composition): pure transformation stage
 * in the emit pipeline — SseEvent → string → output stream.
 * Spec V4.0: final class, zero state, pure function.
 *
 * Wire format per WHATWG §9.2.6:
 *   - Each field is "name: value\n"
 *   - Multi-line data is split into multiple "data:" lines
 *   - Event is terminated by an empty line (\n)
 *   - Comment lines start with colon (used for keep-alive)
 *
 * Field order: id → event → retry → data (matches common convention;
 * the spec does not mandate order).
 *
 * @see https://html.spec.whatwg.org/multipage/server-sent-events.html#event-stream-interpretation
 */
final class EventSerializer
{
    /**
     * Serializes an SseEvent into its wire representation.
     *
     * The returned string always ends with "\n\n" (event terminator).
     */
    public function serialize(SseEvent $event): string
    {
        $output = '';

        if ($event->id !== null) {
            $output .= "id: {$event->id}\n";
        }

        if ($event->event !== null) {
            $output .= "event: {$event->event}\n";
        }

        if ($event->retry !== null) {
            $output .= "retry: {$event->retry}\n";
        }

        // WHATWG §9.2.6: multi-line data splits across "data:" fields
        $lines = explode("\n", $event->data);
        foreach ($lines as $line) {
            $output .= "data: {$line}\n";
        }

        $output .= "\n";

        return $output;
    }

    /**
     * Serializes a keep-alive comment.
     *
     * WHATWG §9.2.6: lines starting with U+003A (:) are comments,
     * ignored by the EventSource client. Used to prevent proxy/load
     * balancer idle-timeout disconnects.
     */
    public function comment(string $text = ''): string
    {
        return ": {$text}\n\n";
    }
}
