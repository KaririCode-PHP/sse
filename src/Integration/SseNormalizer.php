<?php

declare(strict_types=1);

namespace KaririCode\Sse\Integration;

use KaririCode\Router\Contract\RequestNormalizer;
use KaririCode\Router\Core\NormalizedRequest;
use KaririCode\Sse\Exception\UnsupportedRequestException;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Lets kariricode/router route event-stream subscriptions apart from plain
 * GET handlers. It claims a PSR-7 server request whose Accept header lists
 * text/event-stream with a non-zero quality (RFC 9110 §12.5.1) and maps it
 * to the pseudo-method "SSE" and the request path, so routes registered for
 * "SSE" receive the subscriptions. `*\/*` and `text/*` do not count: a
 * browser's EventSource names the media type, and wildcards would take
 * ordinary page requests from the HTTP normalizer. A client built on fetch()
 * may subscribe with POST; it maps to "SSE" too.
 *
 * ARFA 1.3: P4 (protocol agnosticism: the router knows no SSE semantics).
 * Specification 4.8.1: final, stateless; the `object` parameters are the router's
 * accepted deviation (kariricode/router ADR-002).
 *
 * Preconditions: normalize() is called for a request canNormalize()
 * accepted; anything else throws UnsupportedRequestException (1630).
 *
 * Thread-safety: stateless; safe to share between fibers.
 *
 * Side effects: none; the request is carried in NormalizedRequest, not
 * changed.
 *
 * Example:
 *
 * ```php
 * // illustrative: $request is the PSR-7 server request of your HTTP library, and $routes your router
 * use KaririCode\Sse\Integration\SseNormalizer;
 *
 * $normalizer = new SseNormalizer();
 * if ($normalizer->canNormalize($request)) {
 *     $subscription = $normalizer->normalize($request);
 *     $match = $routes->match($subscription->method, $subscription->uri);   // a route registered for "SSE"
 * }
 * ```
 *
 * References: kariricode/router RequestNormalizer; RFC 9110 §12.4.2
 * (quality values) and §12.5.1 (Accept); WHATWG HTML §9.2.2; ADR-001.
 *
 * @see https://www.rfc-editor.org/rfc/rfc9110#section-12.5.1
 *
 * @api
 */
final class SseNormalizer implements RequestNormalizer
{
    /** The pseudo-method that event-stream routes are registered under. */
    public const string METHOD = 'SSE';

    private const string MEDIA_TYPE = 'text/event-stream';

    #[\Override]
    public function canNormalize(object $request): bool
    {
        return $request instanceof ServerRequestInterface && self::acceptsEventStream($request->getHeaderLine('Accept'));
    }

    #[\Override]
    public function normalize(object $request): NormalizedRequest
    {
        if (!$request instanceof ServerRequestInterface || !self::acceptsEventStream($request->getHeaderLine('Accept'))) {
            throw UnsupportedRequestException::notAnEventStreamRequest();
        }

        $path = $request->getUri()->getPath();

        return new NormalizedRequest(method: self::METHOD, uri: $path === '' ? '/' : $path, original: $request);
    }

    private static function acceptsEventStream(string $accept): bool
    {
        foreach (explode(',', $accept) as $range) {
            $parameters = explode(';', $range);

            if (strtolower(trim(array_shift($parameters))) === self::MEDIA_TYPE && !self::refused($parameters)) {
                return true;
            }
        }

        return false;
    }

    /**
     * True when the parameters carry q=0, "not acceptable" (RFC 9110 §12.4.2).
     *
     * @param list<string> $parameters
     */
    private static function refused(array $parameters): bool
    {
        foreach ($parameters as $parameter) {
            if (preg_match('/\A\s*q\s*=\s*0(?:\.0{0,3})?\s*\z/i', $parameter) === 1) {
                return true;
            }
        }

        return false;
    }
}
