<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScanCache;

use PhpParser\Node;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A made-up rule that walks the whole tree twenty times.
 *
 * @implements FileScan<never>
 */
final readonly class ExpensiveRule implements FileScan
{
    public function key(): string
    {
        return self::class.bin2hex(random_bytes(8));
    }

    public function collect(ParsedFile $file): array
    {
        foreach (range(1, 20) as $round) {
            NodeIndex::find($file->statements, static fn (Node $node): bool => false);
        }

        return [];
    }
}
