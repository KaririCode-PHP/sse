<?php

declare(strict_types=1);

namespace KaririCode\Sse\Exception;

use KaririCode\Exception\ValidationException;

/**
 * SseNormalizer::normalize() received a request that canNormalize() would
 * refuse: not a PSR-7 server request, or one whose Accept header does not
 * ask for text/event-stream. The router calls normalize() only after
 * canNormalize() accepted the request, so this marks a caller that skipped
 * that step.
 *
 * Preconditions: the message never repeats the request or its headers.
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     if ($normalizer->canNormalize($request)) {
 *         $normalized = $normalizer->normalize($request);  // never throws here
 *     }
 *
 * References: KaririCode Spec V4.3.3 §8.4; kariricode/router
 * RequestNormalizer; ADR-003.
 *
 * @see https://www.rfc-editor.org/rfc/rfc9110#section-12.5.1
 *
 * @api
 */
final class UnsupportedRequestException extends ValidationException
{
    public static function notAnEventStreamRequest(): self
    {
        return new self(SseCode::UnsupportedRequest, 'The request is not a PSR-7 server request that accepts text/event-stream.');
    }
}
