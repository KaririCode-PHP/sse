<?php

declare(strict_types=1);

namespace KaririCode\Sse\Tests\Conformance;

use KaririCode\Exception\ErrorCodeTable;
use KaririCode\Sse\Exception\SseCode;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * SseCode against the ecosystem registry of record, CODE-BLOCKS.md of
 * kariricode/exception, read from the installed package (ADR-003).
 */
#[CoversNothing]
final class CodeBlockRegistryTest extends TestCase
{
    private const string REGISTRY = __DIR__ . '/../../vendor/kariricode/exception/CODE-BLOCKS.md';

    #[Test]
    public function sseCodeIsAValidCodeTable(): void
    {
        $table = new ErrorCodeTable(SseCode::class);

        self::assertSame('SSE', $table->prefix);
        self::assertSame([1600, 1699], [$table->block->first, $table->block->last]);
    }

    #[Test]
    public function theRegistryGivesThisPackageItsBlockAndPrefix(): void
    {
        $rows = array_values(array_filter(
            file(self::REGISTRY, FILE_IGNORE_NEW_LINES) ?: [],
            static fn(string $line): bool => str_contains($line, '| kariricode/sse |'),
        ));

        self::assertCount(1, $rows, 'one block for kariricode/sse');
        self::assertMatchesRegularExpression('/\A\| 1600–1699 \| SSE \| kariricode\/sse \| (released|claimed) \|/u', $rows[0]);
    }

    #[Test]
    public function codesFollowTheDocumentedLayout(): void
    {
        $ranges = [
            'event fields' => [1600, 1609],
            'configuration' => [1610, 1619],
            'output stream' => [1620, 1629],
            'router normalizer' => [1630, 1639],
        ];

        foreach (SseCode::cases() as $case) {
            $inRange = array_filter($ranges, static fn(array $range): bool => $case->value >= $range[0] && $case->value <= $range[1]);
            self::assertCount(1, $inRange, $case->name . ' sits in a documented range');
        }
    }
}
