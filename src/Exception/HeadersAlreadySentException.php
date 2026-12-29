<?php

declare(strict_types=1);

namespace KaririCode\Sse\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * The emitter found output already sent, so the event-stream headers can
 * no longer be: code printed something before the stream started (E-076).
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code SSE_1620
 * (SseCode::HeadersAlreadySent). Its private constructor fixes the code;
 * each named constructor states one rule. It implements StreamException,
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
 * use KaririCode\Sse\Exception\HeadersAlreadySentException;
 * use KaririCode\Sse\Exception\SseCode;
 *
 * $failure = HeadersAlreadySentException::at('/app/bootstrap.php', 12);
 *
 * assert($failure->errorCode === SseCode::HeadersAlreadySent && $failure->getCode() === 1620);
 * assert($failure->outputFile === '/app/bootstrap.php' && $failure->outputLine === 12);   // what printed too early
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
final class HeadersAlreadySentException extends ConfigurationException implements StreamException
{
    /** The file where output started; not $file, which names the line that threw. */
    public private(set) string $outputFile = '';

    /** The line where output started. */
    public private(set) int $outputLine = 0;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: SseCode::HeadersAlreadySent, message: $message);
    }

    public static function at(string $outputFile, int $outputLine): self
    {
        $failure = new self('Output started at ' . self::quote($outputFile) . ' line ' . $outputLine . ', so the event-stream headers cannot be sent.');
        $failure->outputFile = $outputFile;
        $failure->outputLine = $outputLine;

        return $failure;
    }
}
