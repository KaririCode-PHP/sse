<?php

declare(strict_types=1);

namespace KaririCode\Sse\Exception;

use KaririCode\Exception\RuntimeException;

/**
 * The event stream could not be written: the response had already started,
 * the client went away mid-write, or the emitter was closed. SSE has no
 * close frame, so a failed write is how the server learns that the client
 * disconnected; the emitter closes itself before throwing.
 *
 * Preconditions: headersAlreadySent() names the file and line PHP reports,
 * a server-side location, never request data.
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     try {
 *         $emitter->emit($event);
 *     } catch (StreamException) {
 *         return;  // the client left; stop producing events
 *     }
 *
 * References: KaririCode Spec V4.3.3 §8.4; WHATWG HTML §9.2.4; ADR-001;
 * ADR-003.
 *
 * @see https://html.spec.whatwg.org/multipage/server-sent-events.html#sse-processing-model
 *
 * @api
 */
final class StreamException extends RuntimeException
{
    public static function headersAlreadySent(string $file, int $line): self
    {
        return new self(SseCode::HeadersAlreadySent, sprintf('Output started at %s line %d, so the event-stream headers cannot be sent.', self::quote($file), $line));
    }

    public static function writeFailed(): self
    {
        return new self(SseCode::WriteFailed, 'Writing to the output stream failed; the client has probably disconnected.');
    }

    public static function closed(): self
    {
        return new self(SseCode::StreamClosed, 'The output stream is closed.');
    }
}
