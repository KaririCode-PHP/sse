<?php

declare(strict_types=1);

namespace KaririCode\Sse\Exception;

use KaririCode\Exception\CodeBlock;
use KaririCode\Exception\ErrorCode;

/**
 * The error codes of kariricode/sse: block 1600–1699 of the ecosystem
 * registry under the prefix SSE, so a log line that starts with
 * `[SSE_1621]` names this package and one failure. The layout follows the
 * life of a stream:
 *
 *     1600–1609  event fields that would break the wire format
 *     1610–1619  configuration of the emitter and the store
 *     1620–1629  the output stream
 *     1630–1639  the request normalizer for kariricode/router
 *
 * Preconditions: a code is stable API (registry rule 4). A case is never
 * renumbered and a retired value is never reused.
 *
 * Thread-safety: enum cases are immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Sse\Event\SseEvent;
 * use KaririCode\Sse\Exception\InvalidEventException;
 * use KaririCode\Sse\Exception\SseCode;
 *
 * try {
 *     new SseEvent('payload', id: "42\nevent: admin");
 * } catch (InvalidEventException $refused) {
 *     assert($refused->errorCode === SseCode::InvalidEventId && $refused->getCode() === 1600);
 * }
 * assert(isset($refused) && SseCode::prefix() === 'SSE');
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4; kariricode/exception ErrorCode
 * and CODE-BLOCKS.md; ADR-003.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
enum SseCode: int implements ErrorCode
{
    case InvalidEventId = 1600;
    case InvalidEventType = 1601;
    case InvalidRetry = 1602;
    case InvalidRetryInterval = 1610;
    case InvalidCapacity = 1611;
    case InvalidOutput = 1612;
    case HeadersAlreadySent = 1620;
    case WriteFailed = 1621;
    case StreamClosed = 1622;
    case UnsupportedRequest = 1630;

    #[\Override]
    public static function prefix(): string
    {
        return 'SSE';
    }

    #[\Override]
    public static function block(): CodeBlock
    {
        return new CodeBlock(1600, 1699);
    }
}
