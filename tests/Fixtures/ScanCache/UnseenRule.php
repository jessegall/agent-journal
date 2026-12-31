<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScanCache;

use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Reads nothing of a file, under a name no walk has seen.
 *
 * @implements FileScan<never>
 */
final readonly class UnseenRule implements FileScan
{
    public function __construct(private string $name) {}

    public function key(): string
    {
        return $this->name;
    }

    public function collect(ParsedFile $file): array
    {
        return [];
    }
}
