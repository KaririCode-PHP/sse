<?php

declare(strict_types=1);

namespace KaririCode\Sse\Exception;

use KaririCode\Exception\ErrorCode;
use Throwable;

/**
 * The event stream cannot be written (1620–1622): output was sent before
 * the stream started, the client went away mid-write (Runtime), or the
 * emitter was closed. SSE has no close frame, so a failed write is how the
 * server learns that the client disconnected.
 *
 * Implemented by the final failures HeadersAlreadySentException
 * (SSE_1620), StreamClosedException (SSE_1622), WriteFailedException
 * (SSE_1621). Since 6.0.0 it is an interface: each failure is its own
 * final class (ADR-007), and a catch of this name keeps working.
 *
 * Preconditions: implemented only by the final exceptions of this
 * namespace.
 *
 * Thread-safety: an interface.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Sse\Core\Emitter\SseEmitter;
 * use KaririCode\Sse\Event\SseEvent;
 * use KaririCode\Sse\Exception\SseCode;
 * use KaririCode\Sse\Exception\StreamException;
 *
 * $emitter = new SseEmitter(output: fopen('php://memory', 'r'));   // a client that no longer takes data
 *
 * $sent = 0;
 * try {
 *     $emitter->start();
 *     while (true) {
 *         $emitter->emit(SseEvent::message('tick'));
 *         ++$sent;
 *     }
 * } catch (StreamException $ended) {
 *     assert($sent === 0 && $ended->errorCode === SseCode::WriteFailed);   // stop producing events
 * }
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4; ADR-003, ADR-007.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
interface StreamException extends Throwable
{
    /** The case of SseCode this failure carries; getCode() returns its value. */
    public ErrorCode $errorCode { get; }
}
