<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScanCache;

use PhpParser\Node;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Walks the whole tree of a file once.
 *
 * @implements FileScan<never>
 */
final readonly class ModestRule implements FileScan
{
    public function key(): string
    {
        return self::class.bin2hex(random_bytes(8));
    }

    public function collect(ParsedFile $file): array
    {
        NodeIndex::find($file->statements, static fn (Node $node): bool => false);

        return [];
    }
}
