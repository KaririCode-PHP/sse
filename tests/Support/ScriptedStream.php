<?php

declare(strict_types=1);

namespace KaririCode\Sse\Tests\Support;

/**
 * A stream wrapper whose writes follow a script, so a test can see what a
 * socket does and a memory stream does not: a write that stops part-way
 * (PHP then returns the bytes written so far), a stream that accepts
 * nothing, and each fflush().
 */
final class ScriptedStream
{
    private const string SCHEME = 'sse-scripted';

    /** @var resource|null set by PHP for every wrapper instance */
    public mixed $context = null;

    public static string $written = '';

    public static int $flushes = 0;

    /** Bytes accepted before one write returns 0; null never stalls. */
    private static ?int $stallAfter = null;

    private static bool $acceptsNothing = false;

    /**
     * @return resource
     */
    public static function open(?int $stallAfter = null, bool $acceptsNothing = false): mixed
    {
        if (in_array(self::SCHEME, stream_get_wrappers(), true)) {
            stream_wrapper_unregister(self::SCHEME);
        }

        stream_wrapper_register(self::SCHEME, self::class);
        self::$written = '';
        self::$flushes = 0;
        self::$stallAfter = $stallAfter;
        self::$acceptsNothing = $acceptsNothing;
        $stream = fopen(self::SCHEME . '://out', 'w');

        return is_resource($stream) ? $stream : throw new \LogicException('the wrapper did not open');
    }

    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        return true;
    }

    public function stream_write(string $data): int
    {
        if (self::$acceptsNothing) {
            return 0;
        }

        if (self::$stallAfter !== null && strlen(self::$written) >= self::$stallAfter) {
            self::$stallAfter = null;

            return 0;
        }

        $accepted = self::$stallAfter === null ? $data : substr($data, 0, max(1, self::$stallAfter - strlen(self::$written)));
        self::$written .= $accepted;

        return strlen($accepted);
    }

    public function stream_flush(): bool
    {
        ++self::$flushes;

        return true;
    }

    public function stream_eof(): bool
    {
        return false;
    }
}
