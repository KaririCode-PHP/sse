<?php

declare(strict_types=1);

namespace KaririCode\Sse\Exception;

use KaririCode\Exception\ErrorCode;
use Throwable;

/**
 * An event the application built would break the event stream (1600–1602):
 * an id or a type with a line break, a negative retry delay. The
 * application passes the event, so each is a Configuration failure.
 *
 * Implemented by the final failures InvalidEventIdException (SSE_1600),
 * InvalidEventTypeException (SSE_1601), InvalidRetryException (SSE_1602).
 * Since 6.0.0 it is an interface: each failure is its own final class
 * (ADR-007), and a catch of this name keeps working.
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
 *     try {
 *         $event = new SseEvent(data: $text, id: $id);
 *     } catch (InvalidEventException $e) {
 *         $log->error($e->getMessage(), ['code' => $e->errorCode->value]);
 *     }
 *
 * References: KaririCode Specification 4.8.1 §8.4; ADR-003, ADR-007.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
interface InvalidEventException extends Throwable
{
    /** The case of SseCode this failure carries; getCode() returns its value. */
    public ErrorCode $errorCode { get; }
}
