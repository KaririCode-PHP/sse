<?php

declare(strict_types=1);

namespace KaririCode\Sse\Core\Emitter;

use KaririCode\Exception\Failure;
use KaririCode\Sse\Contract\Emitter;
use KaririCode\Sse\Event\EventSerializer;
use KaririCode\Sse\Event\SseEvent;
use KaririCode\Sse\Exception\HeadersAlreadySentException;
use KaririCode\Sse\Exception\InvalidOutputException;
use KaririCode\Sse\Exception\InvalidRetryIntervalException;
use KaririCode\Sse\Exception\StreamClosedException;
use KaririCode\Sse\Exception\WriteFailedException;

/**
 * Writes Server-Sent Events to the PHP SAPI output, or to a stream given to
 * the constructor. With the SAPI output, start() sends the event-stream
 * headers (Content-Type, Cache-Control, Connection, and X-Accel-Buffering
 * for nginx), ends the output buffers and turns on implicit flushing; every
 * event is flushed as soon as it is written. A given stream gets no
 * headers, belongs to the caller and is not closed by close(), which suits
 * tests and servers that hand over the connection as a blocking stream. For
 * a server that gives a response object instead (Swoole, RoadRunner), write
 * the frames of EventSerializer to that object. SSE has no close frame: a
 * failed write is how the server learns that the client left, so the
 * emitter closes itself and throws StreamException. fail() ends the stream
 * with the error event of a failure (ADR-006).
 *
 * ARFA 1.3: P2 (terminal stage: event → frame → client). Specification 4.8.1:
 * final service holding the state of one connection.
 *
 * Preconditions: with the SAPI output, nothing may have been sent before
 * start(); a long-running stream also needs set_time_limit() and, for
 * connection_aborted() to see the client leave, ignore_user_abort(true). PHP
 * sees that only when it writes, so a loop that waits for events calls
 * ping(). A given stream must be writable and in blocking mode: a write that
 * a full buffer refuses is taken for a client that left.
 *
 * Thread-safety: one emitter per client connection, used from the fiber
 * that serves it.
 *
 * Side effects: writes to the output; with the SAPI output, start() sends
 * headers, ends every output buffer and enables implicit flushing.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Sse\Core\Emitter\SseEmitter;
 * use KaririCode\Sse\Event\SseEvent;
 *
 * $wire = fopen('php://memory', 'w+');   // in a controller, leave the output out: the SAPI output is used
 * assert($wire !== false);
 *
 * $emitter = new SseEmitter(output: $wire);
 * $emitter->start();
 * $emitter->emit(SseEvent::named('price', '{"sku":"A-1","cents":990}')->withId('42'));
 * $emitter->ping();
 *
 * assert($emitter->isConnected());
 * assert(str_contains((string) stream_get_contents($wire, offset: 0), "event: price\n"));
 * ```
 *
 * References: WHATWG HTML §9.2; RFC 9110 §8.3 (Content-Type); ADR-001,
 * ADR-006; KaririCode Specification ADR-001 (decision 5).
 *
 * @see https://html.spec.whatwg.org/multipage/server-sent-events.html#server-sent-events-intro
 *
 * @api
 */
final class SseEmitter implements Emitter
{
    private readonly EventSerializer $serializer;

    /** The emitter opened the stream (php://output), so it closes it. */
    private readonly bool $ownsStream;

    private bool $started = false;

    private bool $closed = false;

    /** @var resource|null */
    private mixed $stream;

    /**
     * @param int   $retryMilliseconds reconnection delay sent when the stream starts
     * @param mixed $output            an open stream resource to write to, or null for the
     *                                 SAPI output; anything else throws 1612
     */
    public function __construct(
        private readonly int $retryMilliseconds = 3000,
        mixed $output = null,
    ) {
        if ($retryMilliseconds < 0) {
            throw InvalidRetryIntervalException::negative();
        }

        if ($output !== null && !self::isOpenStream($output)) {
            throw InvalidOutputException::notAStream();
        }

        $this->serializer = new EventSerializer();
        $this->stream = $output;
        $this->ownsStream = $output === null;
    }

    #[\Override]
    public function start(): void
    {
        if ($this->started) {
            return;
        }

        if ($this->closed) {
            throw StreamClosedException::afterClose();
        }

        $this->stream ??= self::openSapiOutput();
        $this->started = true;
        $this->write('retry: ' . $this->retryMilliseconds . "\n\n");
    }

    #[\Override]
    public function emit(SseEvent $event): void
    {
        $this->start();
        $this->write($this->serializer->serialize($event));
    }

    /**
     * Ends the stream with the error event of $failure (SseEvent::failure()).
     * A failure known before the first event belongs to the HTTP status:
     * throw it to the HTTP layer instead of starting the stream. Called
     * before start(), fail() still starts the stream, so the client learns
     * why it ends. A client that left makes it throw StreamException, as
     * emit() does.
     */
    public function fail(Failure $failure): void
    {
        $this->emit(SseEvent::failure($failure));
        $this->close();
    }

    #[\Override]
    public function ping(): void
    {
        $this->start();
        $this->write($this->serializer->comment('ping'));
    }

    #[\Override]
    public function isConnected(): bool
    {
        if ($this->closed || !$this->started || !self::isOpenStream($this->stream)) {
            return false;
        }

        if ($this->ownsStream && self::isSapi()) {
            return connection_aborted() === 0;
        }

        return !feof($this->stream);
    }

    #[\Override]
    public function close(): void
    {
        if ($this->closed) {
            return;
        }

        $this->closed = true;
        $stream = $this->stream;
        $this->stream = null;

        if ($this->ownsStream && self::isOpenStream($stream)) {
            fclose($stream);
        }
    }

    private function write(string $data): void
    {
        $stream = $this->stream;

        if ($this->closed || !self::isOpenStream($stream)) {
            throw StreamClosedException::afterClose();
        }

        // fwrite() may write part of the data; a partial frame would corrupt
        // the stream, so the rest is written until done or refused.
        for ($offset = 0, $length = strlen($data); $offset < $length; $offset += $written) {
            $written = self::quietly(static fn(): int|false => fwrite($stream, substr($data, $offset)));

            if ($written === false || $written === 0) {
                $this->close();

                throw WriteFailedException::refused();
            }
        }

        if ($this->ownsStream && self::isSapi()) {
            flush();

            return;
        }

        fflush($stream);
    }

    /**
     * @return resource
     */
    private static function openSapiOutput(): mixed
    {
        if (headers_sent($file, $line)) {
            throw HeadersAlreadySentException::at($file, $line);
        }

        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');
        self::endOutputBuffers();
        ob_implicit_flush(true);

        $stream = self::quietly(static fn(): mixed => fopen('php://output', 'w'));

        return self::isOpenStream($stream) ? $stream : throw WriteFailedException::refused();
    }

    /**
     * Flushes and removes the output buffers; one that refuses removal ends
     * the loop. An empty one goes without a flush: a buffer that compresses
     * (zlib.output_compression, ob_gzhandler) would announce gzip and end it,
     * and a browser could not read the events that follow.
     */
    private static function endOutputBuffers(): void
    {
        while (ob_get_level() > 0) {
            if (!self::quietly(static fn(): bool => ob_get_length() === 0 ? ob_end_clean() : ob_end_flush())) {
                return;
            }
        }
    }

    /**
     * @phpstan-assert-if-true resource $value
     * @psalm-assert-if-true resource $value
     */
    private static function isOpenStream(mixed $value): bool
    {
        return is_resource($value) && get_resource_type($value) === 'stream';
    }

    private static function isSapi(): bool
    {
        return PHP_SAPI !== 'cli' && PHP_SAPI !== 'phpdbg';
    }

    /**
     * Runs $operation with PHP warnings silenced: a write to a client that
     * left raises "Broken pipe", and the false it returns is what the
     * emitter acts on.
     *
     * @template T
     *
     * @param \Closure(): T $operation
     *
     * @return T
     */
    private static function quietly(\Closure $operation): mixed
    {
        set_error_handler(static fn(): bool => true);

        try {
            return $operation();
        } finally {
            restore_error_handler();
        }
    }
}
