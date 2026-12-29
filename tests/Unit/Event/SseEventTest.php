<?php

declare(strict_types=1);

namespace KaririCode\Sse\Tests\Unit\Event;

use KaririCode\Contract\Exception\NotFound;
use KaririCode\Contract\Exception\ResourceExhausted;
use KaririCode\Contract\Result\ValidationError;
use KaririCode\Contract\Result\ValidationResult;
use KaririCode\Exception\Failure;
use KaririCode\Sse\Event\SseEvent;
use KaririCode\Sse\Exception\InvalidEventException;
use KaririCode\Sse\Exception\SseCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(SseEvent::class)]
final class SseEventTest extends TestCase
{
    #[Test]
    public function factoriesSetOnlyWhatTheyName(): void
    {
        $message = SseEvent::message('hello');
        $named = SseEvent::named('update', 'payload');

        self::assertSame(['hello', null, null, null], [$message->data, $message->event, $message->id, $message->retry]);
        self::assertSame(['payload', 'update', null, null], [$named->data, $named->event, $named->id, $named->retry]);
    }

    #[Test]
    public function withersReturnNewEventsAndKeepTheOtherFields(): void
    {
        $original = SseEvent::named('update', 'payload');
        $withId = $original->withId('42');
        $both = $withId->withRetry(5000);

        self::assertNull($original->id);
        self::assertNotSame($original, $withId);
        self::assertSame(['payload', 'update', '42', null], [$withId->data, $withId->event, $withId->id, $withId->retry]);
        self::assertSame(['payload', 'update', '42', 5000], [$both->data, $both->event, $both->id, $both->retry]);
        self::assertSame(['payload', 'update', null, 0], [$original->withRetry(0)->data, $original->withRetry(0)->event, $original->withRetry(0)->id, $original->withRetry(0)->retry]);
    }

    #[Test]
    public function dataMayHoldAnyTextAndTheIdMayBeEmpty(): void
    {
        $event = new SseEvent("line1\r\nline2\rline3\n\0", 'with space', '', 0);

        self::assertSame("line1\r\nline2\rline3\n\0", $event->data);
        self::assertSame('', $event->id, 'an empty id resets the client last event id');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function idsThatBreakTheStream(): iterable
    {
        yield 'line feed' => ["42\nevent: admin"];
        yield 'carriage return' => ["42\revent: admin"];
        yield 'crlf' => ["42\r\n"];
        yield 'nul' => ["4\x002"];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('idsThatBreakTheStream')]
    public function anIdThatWouldSplitTheFieldIsRefused(string $id): void
    {
        $this->assertRefused(SseCode::InvalidEventId, static fn(): SseEvent => new SseEvent('x', id: $id), $id);
        $this->assertRefused(SseCode::InvalidEventId, static fn(): SseEvent => SseEvent::message('x')->withId($id), $id);
    }

    #[Test]
    #[Group('fail-closed')]
    public function anEventTypeWithALineBreakIsRefused(): void
    {
        foreach (["a\nb", "a\rb", "a\r\n"] as $type) {
            $this->assertRefused(SseCode::InvalidEventType, static fn(): SseEvent => SseEvent::named($type, 'x'), $type);
        }

        self::assertSame("nul\0ok", SseEvent::named("nul\0ok", 'x')->event, 'only line breaks split the event field');
    }

    #[Test]
    #[Group('fail-closed')]
    public function aNegativeRetryIsRefused(): void
    {
        $this->assertRefused(SseCode::InvalidRetry, static fn(): SseEvent => new SseEvent('x', retry: -1), '-1');
        $this->assertRefused(SseCode::InvalidRetry, static fn(): SseEvent => SseEvent::message('x')->withRetry(-5000), '-5000');
    }

    /** ADR-006: the error event carries the failure as JSON and its delay as the reconnection time. */
    #[Test]
    public function aFailureBecomesAnErrorEventWithOnlyTheFieldsItHas(): void
    {
        $notFound = SseEvent::failure(Failure::of(new class ('[INV_7210] The invoice does not exist.') extends \RuntimeException implements NotFound {}));
        $quota = SseEvent::failure(Failure::of(new class ('quota') extends \RuntimeException implements ResourceExhausted {
            public ?int $retryAfterSeconds = 30;
        }));
        $internal = SseEvent::failure(Failure::of(new \LogicException('secret')));

        self::assertSame(['error', null, null], [$notFound->event, $notFound->id, $notFound->retry]);
        self::assertSame('{"code":"NOT_FOUND","message":"The invoice does not exist.","reason":"INV_7210"}', $notFound->data);
        self::assertSame(['error', 30_000], [$quota->event, $quota->retry]);
        self::assertSame('{"code":"RESOURCE_EXHAUSTED","message":"Too many requests; try again later.","retryAfterSeconds":30}', $quota->data);
        self::assertSame('{"code":"INTERNAL","message":"The server could not complete the request."}', $internal->data);
    }

    #[Test]
    public function theFieldErrorsOfAValidationFailureAreListed(): void
    {
        $result = new class implements ValidationResult {
            public bool $isValid = false;

            /** @var list<ValidationError> */
            public array $errors;

            public function __construct()
            {
                $this->errors = [new class implements ValidationError {
                    public string $field = 'customer.email';
                    public string $code = 'email.format';
                    public string $message = 'The e-mail address is not valid.';
                }];
            }
        };

        self::assertSame(
            '{"code":"VALIDATION","message":"The request content is invalid.","errors":[{"field":"customer.email","code":"email.format","message":"The e-mail address is not valid."}]}',
            SseEvent::failure(Failure::invalid($result))->data,
        );
    }

    #[Test]
    public function aTextThatIsNotUtf8IsRepairedRatherThanRefused(): void
    {
        $failure = Failure::of(new class ("Fatura S\xE3o Paulo n\xE3o existe.") extends \RuntimeException implements NotFound {});

        self::assertSame('{"code":"NOT_FOUND","message":"Fatura S' . "\u{FFFD}" . 'o Paulo n' . "\u{FFFD}" . 'o existe."}', SseEvent::failure($failure)->data);
    }

    /** @param \Closure(): SseEvent $build */
    private function assertRefused(SseCode $code, \Closure $build, string $value): void
    {
        try {
            $build();
            self::fail('expected ' . $code->name);
        } catch (InvalidEventException $e) {
            self::assertSame($code, $e->errorCode);
            self::assertStringStartsWith('[SSE_' . $code->value . '] ', $e->getMessage());
            self::assertStringNotContainsString($value, $e->getMessage(), 'E-047: the value is never echoed');
        }
    }
}
