<?php

declare(strict_types=1);

namespace KaririCode\Sse\Tests\Unit\Exception;

use KaririCode\Sse\Exception\SseException;
use PHPUnit\Framework\TestCase;

final class SseExceptionTest extends TestCase
{
    public function testHeadersSent(): void
    {
        $ex = SseException::headersSent('/app/index.php', 42);

        self::assertStringContainsString('/app/index.php', $ex->getMessage());
        self::assertStringContainsString('42', $ex->getMessage());
        self::assertInstanceOf(\RuntimeException::class, $ex);
    }

    public function testOutputFailed(): void
    {
        $ex = SseException::outputFailed();

        self::assertStringContainsString('output stream', $ex->getMessage());
    }

    public function testStreamClosed(): void
    {
        $ex = SseException::streamClosed();

        self::assertStringContainsString('closed', $ex->getMessage());
    }

    public function testExtendsRuntimeException(): void
    {
        $ex = SseException::outputFailed();

        self::assertInstanceOf(\RuntimeException::class, $ex);
    }
}
