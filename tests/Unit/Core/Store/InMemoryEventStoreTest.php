<?php

declare(strict_types=1);

namespace KaririCode\Sse\Tests\Unit\Core\Store;

use KaririCode\Sse\Core\Store\InMemoryEventStore;
use KaririCode\Sse\Event\SseEvent;
use KaririCode\Sse\Exception\InvalidConfigurationException;
use KaririCode\Sse\Exception\SseCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(InMemoryEventStore::class)]
final class InMemoryEventStoreTest extends TestCase
{
    #[Test]
    public function onlyEventsThatCanBeReplayedAreStored(): void
    {
        $store = new InMemoryEventStore();
        $store->append(SseEvent::message('no id'));
        $store->append(SseEvent::message('empty id')->withId(''));
        $store->append(SseEvent::message('kept')->withId('1'));

        self::assertCount(1, $store);
        self::assertSame(1, $store->count());
    }

    #[Test]
    public function sinceReturnsTheEventsAfterTheIdOldestFirst(): void
    {
        $store = self::storeWith(['1', '2', '3', '4']);

        self::assertSame(['3', '4'], self::ids($store->since('2')));
        self::assertSame(['2', '3', '4'], self::ids($store->since('1')));
        self::assertSame([], $store->since('4'), 'up to date: nothing missed');
    }

    #[Test]
    #[Group('fail-closed')]
    public function anUnknownIdIsNullNotAnEmptyList(): void
    {
        $store = self::storeWith(['1', '2']);

        self::assertNull($store->since('99'));
        self::assertNull((new InMemoryEventStore())->since('1'), 'empty store');
    }

    #[Test]
    public function theOldestEventsDropOutAtCapacity(): void
    {
        $store = self::storeWith(['1', '2', '3', '4', '5'], capacity: 3);

        self::assertCount(3, $store);
        self::assertNull($store->since('2'), 'evicted: too far behind');
        self::assertSame(['4', '5'], self::ids($store->since('3')));
    }

    #[Test]
    public function theDefaultCapacityIsAThousandEvents(): void
    {
        $store = self::storeWith(array_map(strval(...), range(1, 1001)));

        self::assertCount(1000, $store);
        self::assertNull($store->since('1'));
        self::assertCount(999, self::ids($store->since('2')));
    }

    #[Test]
    public function aCapacityOfOneKeepsTheLatestEvent(): void
    {
        $store = self::storeWith(['1', '2'], capacity: 1);

        self::assertCount(1, $store);
        self::assertSame([], $store->since('2'));
        self::assertNull($store->since('1'));
    }

    #[Test]
    public function aRepeatedIdReplaysFromItsLatestOccurrence(): void
    {
        $store = self::storeWith(['a', 'b', 'a', 'c']);

        self::assertSame(['c'], self::ids($store->since('a')));
    }

    #[Test]
    public function clearEmptiesTheStore(): void
    {
        $store = self::storeWith(['1', '2']);
        $store->clear();

        self::assertCount(0, $store);
        self::assertNull($store->since('1'));
    }

    #[Test]
    public function aCapacityBelowOneIsRefused(): void
    {
        foreach ([0, -1] as $capacity) {
            try {
                new InMemoryEventStore($capacity);
                self::fail('capacity ' . $capacity);
            } catch (InvalidConfigurationException $e) {
                self::assertSame(SseCode::InvalidCapacity, $e->errorCode);
            }
        }
    }

    /** @param list<string> $ids */
    private static function storeWith(array $ids, ?int $capacity = null): InMemoryEventStore
    {
        $store = $capacity === null ? new InMemoryEventStore() : new InMemoryEventStore($capacity);

        foreach ($ids as $id) {
            $store->append(SseEvent::message('event ' . $id)->withId($id));
        }

        return $store;
    }

    /**
     * @param list<SseEvent>|null $events
     *
     * @return list<string|null>
     */
    private static function ids(?array $events): array
    {
        self::assertNotNull($events);

        return array_map(static fn(SseEvent $event): ?string => $event->id, $events);
    }
}
