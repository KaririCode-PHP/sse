<?php

declare(strict_types=1);

namespace KaririCode\Sse\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * An event store that would hold no event.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code SSE_1611
 * (SseCode::InvalidCapacity). Its private constructor fixes the code; each
 * named constructor states one rule. It implements
 * InvalidConfigurationException, so a catch of that name takes it with the
 * other failures of its block.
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
 * use KaririCode\Sse\Core\Store\InMemoryEventStore;
 * use KaririCode\Sse\Exception\InvalidCapacityException;
 * use KaririCode\Sse\Exception\SseCode;
 *
 * try {
 *     new InMemoryEventStore(capacity: 0);
 * } catch (InvalidCapacityException $refused) {
 *     assert($refused->errorCode === SseCode::InvalidCapacity && $refused->getCode() === 1611);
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
final class InvalidCapacityException extends ConfigurationException implements InvalidConfigurationException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: SseCode::InvalidCapacity, message: $message);
    }

    public static function belowOne(): self
    {
        return new self('The event store capacity must be at least 1.');
    }
}
