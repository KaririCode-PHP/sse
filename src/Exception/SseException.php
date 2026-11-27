<?php

declare(strict_types=1);

namespace KaririCode\Sse\Exception;

/**
 * Base exception for SSE stream errors (WHATWG §9.2).
 *
 * ARFA 1.3 P2 (Reactive Flow Composition): exceptions propagate up
 * the emit pipeline (handler → emitter → caller) so the caller can
 * decide whether to retry, log, or terminate the stream.
 *
 * Spec V4.0: non-final by design — extensible for domain-specific
 * subclasses if the package grows (e.g. EmitterException).
 * Static factories enforce consistent error messages.
 *
 * The SSE protocol has no close frame — the server simply stops
 * writing and the client's EventSource triggers a reconnection
 * attempt after the configured retry interval (WHATWG §9.2.4).
 *
 * @see https://html.spec.whatwg.org/multipage/server-sent-events.html#server-sent-events-intro
 */
class SseException extends \RuntimeException
{
    public static function headersSent(string $file, int $line): self
    {
        return new self("Headers already sent in {$file}:{$line}");
    }

    public static function outputFailed(): self
    {
        return new self('Failed to write to output stream');
    }

    public static function streamClosed(): self
    {
        return new self('Output stream is closed');
    }
}
