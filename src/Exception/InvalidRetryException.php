<?php

declare(strict_types=1);

namespace KaririCode\Sse\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * An event retry delay below zero milliseconds.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code SSE_1602
 * (SseCode::InvalidRetry). Its private constructor fixes the code; each
 * named constructor states one rule. It implements InvalidEventException,
 * so a catch of that name takes it with the other failures of its block.
 *
 * Preconditions: built only by its named constructors; a message names
 * the rule, never request data.
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Sse\Event\SseEvent;
 * use KaririCode\Sse\Exception\InvalidRetryException;
 *
 * try {
 *     new SseEvent(data: 'x', retry: -1);
 * } catch (InvalidRetryException $refused) {
 *     assert($refused->getCode() === 1602);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-073 … E-076; WHATWG
 * HTML §9.2; ADR-003, ADR-007.
 *
 * @see https://html.spec.whatwg.org/multipage/server-sent-events.html
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class InvalidRetryException extends ConfigurationException implements InvalidEventException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: SseCode::InvalidRetry, message: $message);
    }

    public static function negative(): self
    {
        return new self('The retry delay must be zero or more milliseconds.');
    }
}
