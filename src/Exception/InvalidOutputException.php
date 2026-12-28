<?php

declare(strict_types=1);

namespace KaririCode\Sse\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * An emitter output that is not an open stream resource.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code SSE_1612
 * (SseCode::InvalidOutput). Its private constructor fixes the code; each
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
 * use KaririCode\Sse\Core\Emitter\SseEmitter;
 * use KaririCode\Sse\Exception\InvalidOutputException;
 *
 * try {
 *     new SseEmitter(output: 'php://output');   // a string, not an open stream
 * } catch (InvalidOutputException $refused) {
 *     assert($refused->getCode() === 1612);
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
final class InvalidOutputException extends ConfigurationException implements InvalidConfigurationException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: SseCode::InvalidOutput, message: $message);
    }

    public static function notAStream(): self
    {
        return new self('The emitter output must be an open stream resource.');
    }
}
