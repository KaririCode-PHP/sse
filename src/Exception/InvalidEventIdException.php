<?php

declare(strict_types=1);

namespace KaririCode\Sse\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * An event id with a line break or a NUL character, which would end the
 * field early or reset the last event id of the browser.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code SSE_1600
 * (SseCode::InvalidEventId). Its private constructor fixes the code; each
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
 * use KaririCode\Sse\Exception\InvalidEventIdException;
 *
 * try {
 *     new SseEvent(data: 'x', id: "7\n");
 * } catch (InvalidEventIdException $refused) {
 *     assert($refused->getCode() === 1600);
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
final class InvalidEventIdException extends ConfigurationException implements InvalidEventException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: SseCode::InvalidEventId, message: $message);
    }

    public static function breaksTheStream(): self
    {
        return new self('The event id contains a line break or a NUL character.');
    }
}
