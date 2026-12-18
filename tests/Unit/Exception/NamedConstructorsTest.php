<?php

declare(strict_types=1);

namespace KaririCode\Sse\Tests\Unit\Exception;

use KaririCode\Contract\Exception\ExceptionInterface;
use KaririCode\Exception\Category;
use KaririCode\Sse\Exception\HeadersAlreadySentException;
use KaririCode\Sse\Exception\InvalidCapacityException;
use KaririCode\Sse\Exception\InvalidEventIdException;
use KaririCode\Sse\Exception\InvalidEventTypeException;
use KaririCode\Sse\Exception\InvalidOutputException;
use KaririCode\Sse\Exception\InvalidRetryException;
use KaririCode\Sse\Exception\InvalidRetryIntervalException;
use KaririCode\Sse\Exception\SseCode;
use KaririCode\Sse\Exception\StreamClosedException;
use KaririCode\Sse\Exception\UnsupportedRequestException;
use KaririCode\Sse\Exception\WriteFailedException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;

/**
 * Every named constructor of every failure (ADR-007): the code it carries,
 * the family it answers with, the message it writes and the data it keeps.
 */
#[CoversClass(HeadersAlreadySentException::class)]
#[CoversClass(InvalidCapacityException::class)]
#[CoversClass(InvalidEventIdException::class)]
#[CoversClass(InvalidEventTypeException::class)]
#[CoversClass(InvalidOutputException::class)]
#[CoversClass(InvalidRetryException::class)]
#[CoversClass(InvalidRetryIntervalException::class)]
#[CoversClass(StreamClosedException::class)]
#[CoversClass(UnsupportedRequestException::class)]
#[CoversClass(WriteFailedException::class)]
final class NamedConstructorsTest extends TestCase
{
    /** @return array<string, array{\Closure(): ExceptionInterface, SseCode, Category, string, array<string, mixed>}> */
    public static function namedConstructors(): array
    {
        return [
            'InvalidEventIdException::breaksTheStream' => [
                static fn(): ExceptionInterface => InvalidEventIdException::breaksTheStream(),
                SseCode::InvalidEventId,
                Category::Configuration,
                '[SSE_1600] The event id contains a line break or a NUL character.',
                [],
            ],
            'InvalidEventTypeException::breaksTheStream' => [
                static fn(): ExceptionInterface => InvalidEventTypeException::breaksTheStream(),
                SseCode::InvalidEventType,
                Category::Configuration,
                '[SSE_1601] The event type contains a line break.',
                [],
            ],
            'InvalidRetryException::negative' => [
                static fn(): ExceptionInterface => InvalidRetryException::negative(),
                SseCode::InvalidRetry,
                Category::Configuration,
                '[SSE_1602] The retry delay must be zero or more milliseconds.',
                [],
            ],
            'InvalidRetryIntervalException::negative' => [
                static fn(): ExceptionInterface => InvalidRetryIntervalException::negative(),
                SseCode::InvalidRetryInterval,
                Category::Configuration,
                '[SSE_1610] The emitter reconnection delay must be zero or more milliseconds.',
                [],
            ],
            'InvalidCapacityException::belowOne' => [
                static fn(): ExceptionInterface => InvalidCapacityException::belowOne(),
                SseCode::InvalidCapacity,
                Category::Configuration,
                '[SSE_1611] The event store capacity must be at least 1.',
                [],
            ],
            'InvalidOutputException::notAStream' => [
                static fn(): ExceptionInterface => InvalidOutputException::notAStream(),
                SseCode::InvalidOutput,
                Category::Configuration,
                '[SSE_1612] The emitter output must be an open stream resource.',
                [],
            ],
            'HeadersAlreadySentException::at' => [
                static fn(): ExceptionInterface => HeadersAlreadySentException::at(outputFile: '/srv/app/stream.php', outputLine: 7),
                SseCode::HeadersAlreadySent,
                Category::Configuration,
                '[SSE_1620] Output started at "/srv/app/stream.php" line 7, so the event-stream headers cannot be sent.',
                ['outputFile' => '/srv/app/stream.php', 'outputLine' => 7],
            ],
            'WriteFailedException::refused' => [
                static fn(): ExceptionInterface => WriteFailedException::refused(),
                SseCode::WriteFailed,
                Category::Runtime,
                '[SSE_1621] Writing to the output stream failed; the client has probably disconnected.',
                [],
            ],
            'StreamClosedException::afterClose' => [
                static fn(): ExceptionInterface => StreamClosedException::afterClose(),
                SseCode::StreamClosed,
                Category::Configuration,
                '[SSE_1622] The output stream is closed.',
                [],
            ],
            'UnsupportedRequestException::notAnEventStreamRequest' => [
                static fn(): ExceptionInterface => UnsupportedRequestException::notAnEventStreamRequest(),
                SseCode::UnsupportedRequest,
                Category::Configuration,
                '[SSE_1630] The request is not a PSR-7 server request that accepts text/event-stream.',
                [],
            ],
        ];
    }

    /** @param array<string, mixed> $data */
    #[DataProvider('namedConstructors')]
    #[Test]
    public function aNamedConstructorWritesItsRuleAndKeepsItsData(\Closure $build, SseCode $code, Category $family, string $message, array $data): void
    {
        $failure = $build();

        self::assertInstanceOf(ExceptionInterface::class, $failure);
        self::assertSame($code->value, $failure->getCode());
        self::assertSame($family, Category::of($failure));
        self::assertSame($message, $failure->getMessage());

        foreach ($data as $property => $value) {
            self::assertSame($value, $failure->{$property}, $property);
        }
    }

    #[Test]
    public function everyNamedConstructorHasACase(): void
    {
        $named = [];

        foreach (glob(__DIR__ . '/../../../src/Exception/*Exception.php') ?: [] as $file) {
            $name = 'KaririCode\\Sse\\Exception\\' . basename($file, '.php');

            if (!class_exists($name) && !interface_exists($name)) {
                self::fail($name . ' is not a type');
            }

            $class = new ReflectionClass($name);

            foreach ($class->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->isStatic() && $method->getDeclaringClass()->getName() === $class->getName()) {
                    $named[] = $class->getShortName() . '::' . $method->getName();
                }
            }
        }

        sort($named);
        $cases = array_keys(self::namedConstructors());
        sort($cases);

        self::assertSame($named, $cases);
    }
}
