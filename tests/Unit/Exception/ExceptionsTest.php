<?php

declare(strict_types=1);

namespace KaririCode\Sse\Tests\Unit\Exception;

use KaririCode\Contract\Exception\Configuration;
use KaririCode\Contract\Exception\Runtime;
use KaririCode\Contract\Exception\Validation;
use KaririCode\Exception\ErrorCodeTable;
use KaririCode\Sse\Exception\InvalidConfigurationException;
use KaririCode\Sse\Exception\InvalidEventException;
use KaririCode\Sse\Exception\SseCode;
use KaririCode\Sse\Exception\StreamException;
use KaririCode\Sse\Exception\UnsupportedRequestException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(SseCode::class)]
#[CoversClass(InvalidEventException::class)]
#[CoversClass(InvalidConfigurationException::class)]
#[CoversClass(StreamException::class)]
#[CoversClass(UnsupportedRequestException::class)]
final class ExceptionsTest extends TestCase
{
    /**
     * @return iterable<string, array{\Throwable&\KaririCode\Contract\Exception\ExceptionInterface, SseCode, class-string, string}>
     */
    public static function factories(): iterable
    {
        yield 'id' => [InvalidEventException::idBreaksTheStream(), SseCode::InvalidEventId, Validation::class, 'The event id contains a line break or a NUL character.'];
        yield 'type' => [InvalidEventException::typeBreaksTheStream(), SseCode::InvalidEventType, Validation::class, 'The event type contains a line break.'];
        yield 'retry' => [InvalidEventException::negativeRetry(), SseCode::InvalidRetry, Validation::class, 'The retry delay must be zero or more milliseconds.'];
        yield 'interval' => [InvalidConfigurationException::negativeRetryInterval(), SseCode::InvalidRetryInterval, Configuration::class, 'The emitter reconnection delay must be zero or more milliseconds.'];
        yield 'capacity' => [InvalidConfigurationException::capacityBelowOne(), SseCode::InvalidCapacity, Configuration::class, 'The event store capacity must be at least 1.'];
        yield 'output' => [InvalidConfigurationException::outputIsNotAStream(), SseCode::InvalidOutput, Configuration::class, 'The emitter output must be an open stream resource.'];
        yield 'headers' => [StreamException::headersAlreadySent('/app/index.php', 12), SseCode::HeadersAlreadySent, Runtime::class, 'Output started at "/app/index.php" line 12, so the event-stream headers cannot be sent.'];
        yield 'write' => [StreamException::writeFailed(), SseCode::WriteFailed, Runtime::class, 'Writing to the output stream failed; the client has probably disconnected.'];
        yield 'closed' => [StreamException::closed(), SseCode::StreamClosed, Runtime::class, 'The output stream is closed.'];
        yield 'request' => [UnsupportedRequestException::notAnEventStreamRequest(), SseCode::UnsupportedRequest, Validation::class, 'The request is not a PSR-7 server request that accepts text/event-stream.'];
    }

    /**
     * @param class-string $family
     */
    #[Test]
    #[DataProvider('factories')]
    public function eachFactoryCarriesItsCodeFamilyAndPrefixedMessage(\Throwable $exception, SseCode $code, string $family, string $message): void
    {
        self::assertInstanceOf($family, $exception);
        self::assertSame($code->value, $exception->getCode());
        self::assertSame('[SSE_' . $code->value . '] ' . $message, $exception->getMessage());
    }

    #[Test]
    public function theCodesFormAValidTableInTheirBlock(): void
    {
        $table = new ErrorCodeTable(SseCode::class);

        self::assertSame('SSE', $table->prefix);
        self::assertSame([1600, 1699], [$table->block->first, $table->block->last]);
        self::assertCount(10, SseCode::cases());
    }

    #[Test]
    public function aFileNameWithControlsCannotForgeALogLine(): void
    {
        $message = StreamException::headersAlreadySent("/app/x.php\n[SSE_1600] forged", 3)->getMessage();

        self::assertStringNotContainsString("\n", $message);
    }
}
