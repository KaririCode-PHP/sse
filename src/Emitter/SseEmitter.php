<?php

declare(strict_types=1);

namespace KaririCode\Sse\Emitter;

use KaririCode\Sse\Contract\Emitter;
use KaririCode\Sse\Event\EventSerializer;
use KaririCode\Sse\Event\SseEvent;
use KaririCode\Sse\Exception\SseException;

/**
 * Emits SSE events to the PHP SAPI output stream (WHATWG §9.2).
 *
 * ARFA 1.3 P2 (Reactive Flow Composition): terminal pipeline stage.
 * Application code produces {@see SseEvent} objects → this emitter
 * serializes them via {@see EventSerializer} → writes to php://output
 * → flush to client.
 *
 * Spec V4.0: final class. Configuration injected via constructor.
 *
 * start() sends the required HTTP headers and disables output buffering.
 * Each emit() serializes the event, writes it, and calls flush() to
 * push bytes through any remaining PHP/web-server buffers.
 *
 * Handles client disconnect detection via connection_aborted() — the
 * SSE protocol has no close frame (unlike WebSocket). When the client
 * closes the EventSource, the server discovers disconnect on the next
 * write/flush attempt.
 *
 * For Last-Event-ID reconnection replay, pair this emitter with an
 * {@see \KaririCode\Sse\Contract\EventStore} implementation that
 * buffers emitted events for replay on reconnect (WHATWG §9.2.4).
 *
 * RFC 9110 §8.3: Content-Type: text/event-stream
 *
 * @see https://html.spec.whatwg.org/multipage/server-sent-events.html
 */
final class SseEmitter implements Emitter
{
    private readonly EventSerializer $serializer;
    private bool $started = false;
    private bool $closed = false;

    /** @var resource|null */
    private $stream;

    /**
     * @param resource|null $output Custom output stream (null = php://output).
     *                              Useful for testing without SAPI.
     */
    public function __construct(
        private readonly int $retryMilliseconds = 3000,
        $output = null,
    ) {
        $this->serializer = new EventSerializer();
        $this->stream = $output;
    }

    // ── Emitter Contract ─────────────────────────────────────────────────

    public function start(): void
    {
        if ($this->started) {
            return;
        }

        if ($this->stream === null) {
            $this->sendHeaders();
            $this->disableOutputBuffering();
            $this->stream = fopen('php://output', 'w');
        }

        $this->started = true;

        $this->write("retry: {$this->retryMilliseconds}\n\n");
    }

    public function emit(SseEvent $event): void
    {
        $this->ensureStarted();
        $this->write($this->serializer->serialize($event));
    }

    public function ping(): void
    {
        $this->ensureStarted();
        $this->write($this->serializer->comment('ping'));
    }

    public function isConnected(): bool
    {
        if ($this->closed || !$this->started) {
            return false;
        }

        if (!is_resource($this->stream)) {
            return false;
        }

        // SAPI: connection_aborted() returns 1 if client disconnected
        if ($this->isSapi()) {
            return connection_aborted() === 0;
        }

        return !feof($this->stream);
    }

    public function close(): void
    {
        if ($this->closed) {
            return;
        }

        $this->closed = true;

        if (is_resource($this->stream)) {
            @fclose($this->stream);
        }

        $this->stream = null;
    }

    // ── Internal ─────────────────────────────────────────────────────────

    private function sendHeaders(): void
    {
        if (headers_sent($file, $line)) {
            throw SseException::headersSent($file, $line);
        }

        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');

        // nginx buffers responses by default — this header disables
        // proxy buffering so events reach the client immediately
        header('X-Accel-Buffering: no');
    }

    private function disableOutputBuffering(): void
    {
        while (ob_get_level() > 0) {
            ob_end_flush();
        }

        // implicit_flush=1 forces flush() after every output operation,
        // ensuring SSE events reach the client without manual buffering
        ini_set('implicit_flush', '1');
    }

    private function write(string $data): void
    {
        if (!is_resource($this->stream)) {
            throw SseException::streamClosed();
        }

        $written = @fwrite($this->stream, $data);

        if ($written === false) {
            $this->close();
            throw SseException::outputFailed();
        }

        if ($this->isSapi()) {
            @flush();
        } else {
            @fflush($this->stream);
        }
    }

    private function ensureStarted(): void
    {
        if (!$this->started) {
            $this->start();
        }
    }

    private function isSapi(): bool
    {
        return PHP_SAPI !== 'cli' && PHP_SAPI !== 'phpdbg';
    }
}
