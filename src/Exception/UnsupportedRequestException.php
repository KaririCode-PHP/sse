<?php

declare(strict_types=1);

namespace KaririCode\Sse\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * SseNormalizer::normalize() received a request that canNormalize() would
 * refuse: not a PSR-7 server request, or one whose Accept field does not
 * ask for text/event-stream. The router asks canNormalize() first, so this
 * marks a caller that skipped that step (E-076).
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code SSE_1630
 * (SseCode::UnsupportedRequest). Its private constructor fixes the code;
 * each named constructor states one rule.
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
 * use KaririCode\Sse\Exception\UnsupportedRequestException;
 * use KaririCode\Sse\Integration\SseNormalizer;
 *
 * try {
 *     (new SseNormalizer())->normalize(new stdClass());   // canNormalize() answers false for it
 * } catch (UnsupportedRequestException $refused) {
 *     assert($refused->getCode() === 1630);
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
final class UnsupportedRequestException extends ConfigurationException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: SseCode::UnsupportedRequest, message: $message);
    }

    public static function notAnEventStreamRequest(): self
    {
        return new self('The request is not a PSR-7 server request that accepts text/event-stream.');
    }
}
