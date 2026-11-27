<?php

declare(strict_types=1);

namespace KaririCode\Sse\Contract;

use KaririCode\Sse\Event\SseEvent;

/**
 * Emits Server-Sent Events to a connected client (WHATWG §9.2).
 *
 * ARFA 1.3 P2 (Reactive Flow Composition): terminal stage of the
 * SSE pipeline — handlers produce {@see SseEvent} objects, the emitter
 * serializes and writes them to the output stream.
 *
 * Spec V4.0 §1.3: interface without "Interface" suffix.
 *
 * Implementations handle HTTP headers (Content-Type, Cache-Control),
 * output buffering, and flush semantics. The emitter is responsible
 * for detecting client disconnects (connection_aborted()).
 *
 * For Last-Event-ID reconnection replay, pair the emitter with an
 * {@see EventStore} that buffers emitted events. On reconnect,
 * replay events via since() before resuming the live stream
 * (WHATWG §9.2.4).
 *
 * @see https://html.spec.whatwg.org/multipage/server-sent-events.html
 */
interface Emitter
{
    /**
     * Initializes the SSE stream (headers + output buffer config).
     *
     * MUST be called before any emit(). Sends:
     *   Content-Type: text/event-stream
     *   Cache-Control: no-cache
     *   Connection: keep-alive
     *   X-Accel-Buffering: no (nginx proxy buffering bypass)
     */
    public function start(): void;

    public function emit(SseEvent $event): void;

    /**
     * Sends a keep-alive comment to prevent idle-timeout disconnects.
     */
    public function ping(): void;

    public function isConnected(): bool;

    /**
     * Ends the SSE stream gracefully.
     */
    public function close(): void;
}
