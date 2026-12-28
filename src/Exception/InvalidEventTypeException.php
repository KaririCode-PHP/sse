<?php

declare(strict_types=1);

namespace KaririCode\Sse\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * An event type with a line break, which would end the field early.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code SSE_1601
 * (SseCode::InvalidEventType). Its private constructor fixes the code;
 * each named constructor states one rule. It implements
 * InvalidEventException, so a catch of that name takes it with the other
 * failures of its block.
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
 * use KaririCode\Sse\Exception\InvalidEventTypeException;
 *
 * try {
 *     new SseEvent(data: 'x', event: "tick\r");
 * } catch (InvalidEventTypeException $refused) {
 *     assert($refused->getCode() === 1601);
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
final class InvalidEventTypeException extends ConfigurationException implements InvalidEventException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: SseCode::InvalidEventType, message: $message);
    }

    public static function breaksTheStream(): self
    {
        return new self('The event type contains a line break.');
    }
}
