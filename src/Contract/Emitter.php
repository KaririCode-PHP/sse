<?php

declare(strict_types=1);

namespace KaririCode\Sse\Contract;

use KaririCode\Sse\Event\SseEvent;

/**
 * Sends Server-Sent Events to one connected client. The lifecycle is
 * start() → (emit() | ping())* → close(): start() opens the stream (headers
 * and the first reconnection delay), emit() writes one event, ping() writes
 * a comment that keeps idle proxies from closing the connection, and
 * isConnected() reports whether the client is still there, since SSE has no
 * close frame. Pair an emitter with an EventStore to replay what a
 * reconnecting client missed.
 *
 * ARFA 1.3: P2 (terminal stage of the emit pipeline). Specification 4.8.1:
 * interface without the "Interface" suffix (§16.3).
 *
 * Preconditions: emit() and ping() start the stream when start() was not
 * called; nothing may be written after close().
 *
 * Thread-safety: an emitter owns one client connection; use it from the
 * fiber that serves that client.
 *
 * Side effects: writes to the client connection; start() sends HTTP headers
 * when the emitter writes to the SAPI output.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Sse\Core\Emitter\SseEmitter;
 * use KaririCode\Sse\Event\SseEvent;
 *
 * $wire = fopen('php://memory', 'w+');
 * assert($wire !== false);
 *
 * $emitter = new SseEmitter(retryMilliseconds: 5000, output: $wire);
 * $emitter->start();
 * foreach (['3 new orders', '4 new orders'] as $text) {
 *     $emitter->emit(SseEvent::message($text));
 * }
 * $emitter->close();
 *
 * assert(stream_get_contents($wire, offset: 0) === "retry: 5000\n\ndata: 3 new orders\n\ndata: 4 new orders\n\n");
 * ```
 *
 * References: WHATWG HTML §9.2; ADR-001.
 *
 * @see https://html.spec.whatwg.org/multipage/server-sent-events.html
 *
 * @api
 */
interface Emitter
{
    /** Opens the stream; a second call does nothing. */
    public function start(): void;

    public function emit(SseEvent $event): void;

    /** Writes a keep-alive comment. */
    public function ping(): void;

    public function isConnected(): bool;

    /** Ends the stream; a second call does nothing. */
    public function close(): void;
}
