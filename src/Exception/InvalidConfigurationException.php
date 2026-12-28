<?php

declare(strict_types=1);

namespace KaririCode\Sse\Exception;

use KaririCode\Exception\ErrorCode;
use Throwable;

/**
 * A setting of the emitter or of the event store is refused (1610–1612): a
 * negative retry interval, a store of no event, an output that is not a
 * stream.
 *
 * Implemented by the final failures InvalidCapacityException (SSE_1611),
 * InvalidOutputException (SSE_1612), InvalidRetryIntervalException
 * (SSE_1610). Since 6.0.0 it is an interface: each failure is its own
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
 * use KaririCode\Sse\Core\Store\InMemoryEventStore;
 * use KaririCode\Sse\Exception\InvalidConfigurationException;
 * use KaririCode\Sse\Exception\SseCode;
 *
 * $settings = ['capacity' => 0];   // read from the environment, for instance
 *
 * try {
 *     $store = new InMemoryEventStore($settings['capacity']);
 * } catch (InvalidConfigurationException $refused) {
 *     assert($refused->errorCode === SseCode::InvalidCapacity);   // stop the boot and fix the setting
 * }
 * assert(isset($refused));
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4; ADR-003, ADR-007.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
interface InvalidConfigurationException extends Throwable
{
    /** The case of SseCode this failure carries; getCode() returns its value. */
    public ErrorCode $errorCode { get; }
}
