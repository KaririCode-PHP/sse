<?php

declare(strict_types=1);

namespace KaririCode\Sse\Integration;

use KaririCode\Router\Contract\RequestNormalizer;
use KaririCode\Router\Core\NormalizedRequest;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Bridges SSE HTTP requests into Router V4.1 string-based matching.
 *
 * ARFA 1.3 P4 (Protocol Agnosticism): implements the
 * {@see RequestNormalizer} contract from kariricode/router. This class
 * lives in kariricode/sse (not in Router) so the Router package has
 * zero knowledge of SSE semantics.
 *
 * Spec V4.0: final class, zero state, pure transformation.
 *
 * SSE connections arrive as standard HTTP GET requests with
 * Accept: text/event-stream. This normalizer detects them via the
 * Accept header and maps to pseudo-method "SSE" so route registration
 * can distinguish SSE endpoints from regular GET handlers.
 *
 * Mapping convention (RFC 9110 §12.5.1 — Accept header):
 *   canNormalize → true only when Accept contains text/event-stream
 *   method  → always "SSE" (non-SSE requests are rejected at canNormalize)
 *   uri     → request URI path (e.g. "/events/notifications")
 *   original → the PSR-7 ServerRequest for handler-level access
 *
 * Dependency direction: SSE → Router (never reversed).
 *
 * @see \KaririCode\Router\Contract\RequestNormalizer
 * @see \KaririCode\Router\Core\NormalizedRequest
 * @see https://html.spec.whatwg.org/multipage/server-sent-events.html
 */
final class SseNormalizer implements RequestNormalizer
{
    private const SSE_ACCEPT = 'text/event-stream';

    public function canNormalize(object $request): bool
    {
        if (!$request instanceof ServerRequestInterface) {
            return false;
        }

        // Only claim SSE requests — avoids conflict with HTTP normalizers
        // that also accept ServerRequestInterface (ARFA P4 §3.2)
        return str_contains(
            $request->getHeaderLine('Accept'),
            self::SSE_ACCEPT,
        );
    }

    public function normalize(object $request): NormalizedRequest
    {
        assert($request instanceof ServerRequestInterface);

        return new NormalizedRequest(
            method: 'SSE',
            uri: $request->getUri()->getPath() ?: '/',
            original: $request,
        );
    }
}
