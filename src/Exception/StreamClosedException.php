<?php

declare(strict_types=1);

namespace KaririCode\Sse\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * A write or a start after the emitter was closed, by close() or by a
 * write that failed; isConnected() tells first (§8.5).
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code SSE_1622
 * (SseCode::StreamClosed). Its private constructor fixes the code; each
 * named constructor states one rule. It implements StreamException, so a
 * catch of that name takes it with the other failures of its block.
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
 * use KaririCode\Sse\Event\SseEvent;
 * use KaririCode\Sse\Exception\StreamClosedException;
 *
 * $emitter = new SseEmitter(output: fopen('php://memory', 'w+'));
 * $emitter->start();
 * $emitter->close();
 *
 * try {
 *     $emitter->emit(SseEvent::message('late'));
 * } catch (StreamClosedException $refused) {
 *     assert($refused->getCode() === 1622 && ! $emitter->isConnected());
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
final class StreamClosedException extends ConfigurationException implements StreamException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: SseCode::StreamClosed, message: $message);
    }

    public static function afterClose(): self
    {
        return new self('The output stream is closed.');
    }
}
