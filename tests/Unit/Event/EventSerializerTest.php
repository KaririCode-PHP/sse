<?php

declare(strict_types=1);

namespace KaririCode\Sse\Tests\Unit\Event;

use KaririCode\Sse\Event\EventSerializer;
use KaririCode\Sse\Event\SseEvent;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(EventSerializer::class)]
final class EventSerializerTest extends TestCase
{
    /**
     * @return iterable<string, array{SseEvent, string}>
     */
    public static function frames(): iterable
    {
        yield 'message' => [SseEvent::message('Hello'), "data: Hello\n\n"];
        yield 'named' => [SseEvent::named('notification', '{"type":"info"}'), "event: notification\ndata: {\"type\":\"info\"}\n\n"];
        yield 'every field, in order' => [new SseEvent('payload', 'update', '42', 1000), "id: 42\nevent: update\nretry: 1000\ndata: payload\n\n"];
        yield 'empty id resets the client' => [SseEvent::message('x')->withId(''), "id: \ndata: x\n\n"];
        yield 'zero retry' => [SseEvent::message('x')->withRetry(0), "retry: 0\ndata: x\n\n"];
        yield 'empty data' => [SseEvent::message(''), "data: \n\n"];
        yield 'lf' => [SseEvent::message("a\nb"), "data: a\ndata: b\n\n"];
        yield 'crlf' => [SseEvent::message("a\r\nb"), "data: a\ndata: b\n\n"];
        yield 'lone cr' => [SseEvent::message("a\rb"), "data: a\ndata: b\n\n"];
        yield 'mixed and trailing' => [SseEvent::message("a\r\n\rb\n"), "data: a\ndata: \ndata: b\ndata: \n\n"];
        yield 'leading space kept' => [SseEvent::message(' x'), "data:  x\n\n"];
        yield 'forged field stays data' => [SseEvent::message("ok\revent: admin\nid: 7"), "data: ok\ndata: event: admin\ndata: id: 7\n\n"];
    }

    #[Test]
    #[DataProvider('frames')]
    public function serializesTheWireFormat(SseEvent $event, string $frame): void
    {
        self::assertSame($frame, (new EventSerializer())->serialize($event));
    }

    /** @return iterable<string, array{string}> */
    public static function hostileTexts(): iterable
    {
        yield 'line feed' => ["ok\nevent: admin"];
        yield 'carriage return' => ["ok\rid: 7"];
        yield 'crlf' => ["ok\r\nretry: 1"];
        yield 'an empty line, which would end the event' => ["ok\n\nevent: admin\ndata: forged"];
        yield 'mixed' => ["\r\r\n\nevent: admin\n\r"];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('hostileTexts')]
    public function aLineBreakInDataOrACommentCannotForgeAFieldOrAnEvent(string $text): void
    {
        $serializer = new EventSerializer();

        self::assertMatchesRegularExpression('/\A(?:data: [^\r\n]*\n)+\n\z/', $serializer->serialize(SseEvent::message($text)));
        self::assertMatchesRegularExpression('/\A(?:: [^\r\n]*\n)+\n\z/', $serializer->comment($text));
    }

    /** preg_split() fails with this limit, and the text went out unsplit. */
    #[Test]
    #[Group('fail-closed')]
    public function theLinesAreSplitWhateverTheLimitsOfPcreAre(): void
    {
        $serializer = new EventSerializer();
        $event = SseEvent::message("ok\nevent: admin");
        $limit = ini_set('pcre.backtrack_limit', '0');

        try {
            $frame = $serializer->serialize($event);
            $comment = $serializer->comment("ok\r\nevent: admin");
        } finally {
            ini_set('pcre.backtrack_limit', (string) $limit);
        }

        self::assertSame("data: ok\ndata: event: admin\n\n", $frame);
        self::assertSame(": ok\n: event: admin\n\n", $comment);
    }

    #[Test]
    public function commentsGetOneColonPerLine(): void
    {
        $serializer = new EventSerializer();

        self::assertSame(": \n\n", $serializer->comment());
        self::assertSame(": ping\n\n", $serializer->comment('ping'));
        self::assertSame(": a\n: b\n: c\n\n", $serializer->comment("a\r\nb\rc"));
        self::assertSame(": keep\n: data: injected\n\n", $serializer->comment("keep\ndata: injected"));
    }
}
