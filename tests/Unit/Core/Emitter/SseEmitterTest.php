<?php

declare(strict_types=1);

namespace KaririCode\Sse\Tests\Unit\Core\Emitter;

use KaririCode\Contract\Exception\ResourceExhausted;
use KaririCode\Exception\Failure;
use KaririCode\Sse\Core\Emitter\SseEmitter;
use KaririCode\Sse\Event\SseEvent;
use KaririCode\Sse\Exception\HeadersAlreadySentException;
use KaririCode\Sse\Exception\InvalidConfigurationException;
use KaririCode\Sse\Exception\InvalidRetryIntervalException;
use KaririCode\Sse\Exception\SseCode;
use KaririCode\Sse\Exception\StreamClosedException;
use KaririCode\Sse\Exception\StreamException;
use KaririCode\Sse\Exception\WriteFailedException;
use KaririCode\Sse\Tests\Support\ScriptedStream;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(SseEmitter::class)]
final class SseEmitterTest extends TestCase
{
    /** @var resource */
    private mixed $stream;

    protected function setUp(): void
    {
        $stream = fopen('php://memory', 'w+');
        self::assertIsResource($stream);
        $this->stream = $stream;
    }

    protected function tearDown(): void
    {
        if (is_resource($this->stream)) {
            fclose($this->stream);
        }
    }

    #[Test]
    public function startWritesTheReconnectionDelayOnce(): void
    {
        $emitter = new SseEmitter(retryMilliseconds: 5000, output: $this->stream);
        $emitter->start();
        $emitter->start();

        self::assertSame("retry: 5000\n\n", $this->written());
    }

    #[Test]
    public function aZeroDelayIsAllowed(): void
    {
        (new SseEmitter(retryMilliseconds: 0, output: $this->stream))->start();

        self::assertSame("retry: 0\n\n", $this->written());
    }

    #[Test]
    public function emitWritesWholeFramesAndStartsTheStreamWhenNeeded(): void
    {
        $emitter = new SseEmitter(output: $this->stream);
        $emitter->emit(SseEvent::message('first'));
        $emitter->emit(new SseEvent("two\nlines", 'update', '42', 1000));
        $emitter->ping();

        self::assertSame(
            "retry: 3000\n\n"
            . "data: first\n\n"
            . "id: 42\nevent: update\nretry: 1000\ndata: two\ndata: lines\n\n"
            . ": ping\n\n",
            $this->written(),
        );
    }

    #[Test]
    #[Group('fail-closed')]
    public function aCarriageReturnInTheDataCannotForgeAField(): void
    {
        $emitter = new SseEmitter(output: $this->stream);
        $emitter->emit(SseEvent::message("hi\revent: admin\r\nid: 9"));

        self::assertSame("retry: 3000\n\ndata: hi\ndata: event: admin\ndata: id: 9\n\n", $this->written());
    }

    #[Test]
    public function connectionStateFollowsTheLifecycle(): void
    {
        $emitter = new SseEmitter(output: $this->stream);
        self::assertFalse($emitter->isConnected(), 'not started');

        $emitter->start();
        self::assertTrue($emitter->isConnected());

        $emitter->close();
        $emitter->close();
        self::assertFalse($emitter->isConnected());
        self::assertIsResource($this->stream, 'a given stream belongs to the caller');
    }

    #[Test]
    #[Group('fail-closed')]
    public function nothingIsWrittenAfterClose(): void
    {
        $emitter = new SseEmitter(output: $this->stream);
        $emitter->start();
        $emitter->close();

        foreach ([static fn() => $emitter->emit(SseEvent::message('late')), $emitter->ping(...)] as $write) {
            try {
                $write();
                self::fail('a closed emitter writes nothing');
            } catch (StreamException $e) {
                self::assertSame(SseCode::StreamClosed, $e->errorCode);
            }
        }

        self::assertSame("retry: 3000\n\n", $this->written());
    }

    /** ADR-006: an error event ends the stream. */
    #[Test]
    public function failSendsTheErrorEventAndEndsTheStream(): void
    {
        $emitter = new SseEmitter(output: $this->stream);
        $emitter->emit(SseEvent::message('first'));

        $emitter->fail(Failure::of(new class ('quota') extends \RuntimeException implements ResourceExhausted {
            public ?int $retryAfterSeconds = 30;
        }));

        self::assertSame(
            "retry: 3000\n\n"
            . "data: first\n\n"
            . "event: error\nretry: 30000\ndata: {\"code\":\"RESOURCE_EXHAUSTED\",\"message\":\"Too many requests; try again later.\",\"retryAfterSeconds\":30}\n\n",
            $this->written(),
        );
        self::assertFalse($emitter->isConnected());
        $this->expectExceptionObject(StreamClosedException::afterClose());
        $emitter->emit(SseEvent::message('late'));
    }

    #[Test]
    public function failBeforeTheFirstEventStillTellsTheClientWhyTheStreamEnds(): void
    {
        $emitter = new SseEmitter(output: $this->stream);

        $emitter->fail(Failure::of(new \LogicException('secret')));

        self::assertSame(
            "retry: 3000\n\nevent: error\ndata: {\"code\":\"INTERNAL\",\"message\":\"The server could not complete the request.\"}\n\n",
            $this->written(),
        );
        self::assertFalse($emitter->isConnected());
    }

    #[Test]
    #[Group('fail-closed')]
    public function aClosedEmitterCannotStartAgain(): void
    {
        $emitter = new SseEmitter(output: $this->stream);
        $emitter->close();

        $this->expectExceptionObject(StreamClosedException::afterClose());
        $emitter->start();
    }

    #[Test]
    #[Group('fail-closed')]
    public function aRefusedWriteClosesTheEmitterWithoutAWarning(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'sse-');
        self::assertIsString($file);
        $readOnly = fopen($file, 'r');
        self::assertIsResource($readOnly);
        $emitter = new SseEmitter(output: $readOnly);
        error_clear_last();

        try {
            $emitter->start();
            self::fail('the write must fail');
        } catch (StreamException $e) {
            self::assertSame(SseCode::WriteFailed, $e->errorCode);
            self::assertSame(1621, $e->getCode());
        }

        try {
            self::assertNull(error_get_last(), 'the broken-pipe warning is silenced');
            self::assertFalse($emitter->isConnected(), 'closed before throwing');
            $this->expectExceptionObject(StreamClosedException::afterClose());
            $emitter->emit(SseEvent::message('after failure'));
        } finally {
            fclose($readOnly);
            unlink($file);
        }
    }

    #[Test]
    public function aWriteThatStopsPartWayIsCompletedAndEachFrameIsFlushed(): void
    {
        $stream = ScriptedStream::open(stallAfter: 5);
        $emitter = new SseEmitter(output: $stream);
        $emitter->emit(SseEvent::message('hello'));

        self::assertSame("retry: 3000\n\ndata: hello\n\n", ScriptedStream::$written);
        self::assertSame(2, ScriptedStream::$flushes);
        fclose($stream);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aStreamThatAcceptsNothingFailsTheWrite(): void
    {
        $stream = ScriptedStream::open(acceptsNothing: true);
        $emitter = new SseEmitter(output: $stream);

        try {
            $this->expectExceptionObject(WriteFailedException::refused());
            $emitter->start();
        } finally {
            fclose($stream);
        }
    }

    #[Test]
    public function pingStartsTheStreamWhenNeeded(): void
    {
        (new SseEmitter(output: $this->stream))->ping();

        self::assertSame("retry: 3000\n\n: ping\n\n", $this->written());
    }

    #[Test]
    #[Group('fail-closed')]
    public function aStreamClosedByItsOwnerEndsTheConnection(): void
    {
        $emitter = new SseEmitter(output: $this->stream);
        $emitter->start();
        fclose($this->stream);

        self::assertFalse($emitter->isConnected());
        $this->expectExceptionObject(StreamClosedException::afterClose());
        $emitter->ping();
    }

    #[Test]
    public function aStreamAtItsEndIsNotConnected(): void
    {
        $emitter = new SseEmitter(output: $this->stream);
        $emitter->start();
        rewind($this->stream);
        stream_get_contents($this->stream);

        self::assertFalse($emitter->isConnected(), 'feof() on the given stream');
    }

    #[Test]
    public function theConstructorRefusesANegativeDelay(): void
    {
        $this->expectExceptionObject(InvalidRetryIntervalException::negative());

        new SseEmitter(retryMilliseconds: -1, output: $this->stream);
    }

    #[Test]
    public function theConstructorRefusesAnythingButAnOpenStream(): void
    {
        $closed = fopen('php://memory', 'w+');
        self::assertIsResource($closed);
        fclose($closed);

        foreach (['php://memory', stream_context_create(), $closed, 42] as $output) {
            try {
                new SseEmitter(output: $output);
                self::fail('not an open stream');
            } catch (InvalidConfigurationException $e) {
                self::assertSame(SseCode::InvalidOutput, $e->errorCode);
            }
        }
    }

    /** SapiOutputTest does the same under a web server. */
    #[Test]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function withoutAStreamItEndsTheBuffersAndOpensTheOutputItself(): void
    {
        $emitter = new SseEmitter();
        $seen = $this->withoutPhpUnitsBuffers(static function () use ($emitter): array {
            ob_start();
            ob_start();
            ScriptedStream::replaceTheOutput();

            try {
                $emitter->emit(SseEvent::message('hello'));
                $seen = [ob_get_level(), $emitter->isConnected(), ScriptedStream::$written, ScriptedStream::$flushes];
                $emitter->close();

                return [...$seen, $emitter->isConnected()];
            } finally {
                ScriptedStream::giveTheOutputBack();
            }
        });

        self::assertSame([0, true, "retry: 3000\n\ndata: hello\n\n", 2, false], $seen);
    }

    /** A flush of an empty buffer that compresses would write the header and the end of a gzip stream. */
    #[Test]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function anEmptyBufferEndsWithoutAFlushAndAFilledOneWithIt(): void
    {
        $ended = [];

        $this->withoutPhpUnitsBuffers(static function () use (&$ended): void {
            $handler = static function (string $text, int $phase) use (&$ended): string {
                $ended[] = [$text, ($phase & PHP_OUTPUT_HANDLER_CLEAN) !== 0];

                return '';
            };
            ob_start($handler);
            echo 'earlier output';
            ob_start($handler);
            ScriptedStream::replaceTheOutput();

            try {
                (new SseEmitter())->start();
            } finally {
                ScriptedStream::giveTheOutputBack();
            }
        });

        self::assertSame([['', true], ['earlier output', false]], $ended);
    }

    #[Test]
    #[Group('fail-closed')]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function anOutputThatDoesNotOpenIsRefusedWithoutAWarning(): void
    {
        $this->expectExceptionObject(WriteFailedException::refused());

        $this->withoutPhpUnitsBuffers(static function (): void {
            ScriptedStream::replaceTheOutput(opens: false);

            try {
                (new SseEmitter())->start();
            } finally {
                ScriptedStream::giveTheOutputBack();
            }
        });
    }

    #[Test]
    #[Group('fail-closed')]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function outputBeforeTheStreamIsNamedAndNothingFollowsIt(): void
    {
        $line = 0;

        try {
            $this->withoutPhpUnitsBuffers(static function () use (&$line): void {
                [$line] = [__LINE__, print ' '];
                (new SseEmitter())->start();
            });
            self::fail('the headers are gone');
        } catch (HeadersAlreadySentException $e) {
            self::assertSame([SseCode::HeadersAlreadySent, __FILE__, $line], [$e->errorCode, $e->outputFile, $e->outputLine]);
        }
    }

    /**
     * Runs $test without an output buffer, as a web request starts, and gives
     * PHPUnit back the level it checks after each test.
     *
     * @template T
     *
     * @param \Closure(): T $test
     *
     * @return T
     */
    private function withoutPhpUnitsBuffers(\Closure $test): mixed
    {
        $buffers = ob_get_level();

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        try {
            return $test();
        } finally {
            while (ob_get_level() < $buffers) {
                ob_start();
            }
        }
    }

    private function written(): string
    {
        rewind($this->stream);

        return (string) stream_get_contents($this->stream);
    }
}
