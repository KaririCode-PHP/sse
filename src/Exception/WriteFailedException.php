<?php

declare(strict_types=1);

namespace KaririCode\Sse\Exception;

use KaririCode\Exception\RuntimeException;

/**
 * The stream refused a write: the client went away mid-write, the usual
 * way a server learns that it disconnected. The emitter closes itself
 * before throwing.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Runtime failure, code SSE_1621
 * (SseCode::WriteFailed). Its private constructor fixes the code; each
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
 * use KaririCode\Sse\Exception\WriteFailedException;
 *
 * $emitter = new SseEmitter(output: fopen('php://memory', 'r'));   // refuses every write, as a closed tab does
 *
 * try {
 *     $emitter->start();
 * } catch (WriteFailedException $ended) {
 *     assert($ended->getCode() === 1621 && ! $emitter->isConnected());
 * }
 * assert(isset($ended));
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
final class WriteFailedException extends RuntimeException implements StreamException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: SseCode::WriteFailed, message: $message);
    }

    public static function refused(): self
    {
        return new self('Writing to the output stream failed; the client has probably disconnected.');
    }
}
