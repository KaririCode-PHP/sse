<?php

declare(strict_types=1);

namespace KaririCode\Sse\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * An emitter retry interval below zero milliseconds.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code SSE_1610
 * (SseCode::InvalidRetryInterval). Its private constructor fixes the code;
 * each named constructor states one rule. It implements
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
 * use KaririCode\Sse\Core\Emitter\SseEmitter;
 * use KaririCode\Sse\Exception\InvalidRetryIntervalException;
 *
 * try {
 *     new SseEmitter(retryMilliseconds: -1);
 * } catch (InvalidRetryIntervalException $refused) {
 *     assert($refused->getCode() === 1610);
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
final class InvalidRetryIntervalException extends ConfigurationException implements InvalidConfigurationException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: SseCode::InvalidRetryInterval, message: $message);
    }

    public static function negative(): self
    {
        return new self('The emitter reconnection delay must be zero or more milliseconds.');
    }
}
