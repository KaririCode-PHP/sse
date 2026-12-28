<?php

declare(strict_types=1);

namespace KaririCode\Sse\Tests\Unit\Exception;

use KaririCode\Exception\ErrorCodeTable;
use KaririCode\Sse\Exception\HeadersAlreadySentException;
use KaririCode\Sse\Exception\InvalidCapacityException;
use KaririCode\Sse\Exception\InvalidConfigurationException;
use KaririCode\Sse\Exception\InvalidEventException;
use KaririCode\Sse\Exception\InvalidEventIdException;
use KaririCode\Sse\Exception\SseCode;
use KaririCode\Sse\Exception\StreamClosedException;
use KaririCode\Sse\Exception\StreamException;
use KaririCode\Sse\Exception\WriteFailedException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The catalogue as a whole (ADR-007): the codes form a valid table in their
 * block, the names of 5.x still catch their failures, and a quoted file name
 * cannot forge a log line.
 */
#[CoversClass(SseCode::class)]
#[CoversClass(HeadersAlreadySentException::class)]
final class ExceptionsTest extends TestCase
{
    #[Test]
    public function theCodesFormAValidTableInTheirBlock(): void
    {
        $table = new ErrorCodeTable(SseCode::class);

        self::assertSame('SSE', $table->prefix);
        self::assertSame([1600, 1699], [$table->block->first, $table->block->last]);
        self::assertCount(10, SseCode::cases());
    }

    #[Test]
    public function theNamesOf5xStillCatchTheirFailures(): void
    {
        self::assertInstanceOf(InvalidEventException::class, InvalidEventIdException::breaksTheStream());
        self::assertInstanceOf(InvalidConfigurationException::class, InvalidCapacityException::belowOne());
        self::assertInstanceOf(StreamException::class, WriteFailedException::refused());
        self::assertInstanceOf(StreamException::class, StreamClosedException::afterClose());
        self::assertInstanceOf(StreamException::class, HeadersAlreadySentException::at('/app/index.php', 12));
    }

    #[Test]
    #[Group('fail-closed')]
    public function aFileNameWithControlsCannotForgeALogLine(): void
    {
        $message = HeadersAlreadySentException::at("/app/x.php\n[SSE_1600] forged", 3)->getMessage();

        self::assertStringNotContainsString("\n", $message);
    }
}
