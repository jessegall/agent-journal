<?php

declare(strict_types=1);

namespace App\Projects\Data;

use Spatie\LaravelData\Data;

final class FolderSearchResultData extends Data
{
    /**
     * @param list<string> $paths
     * @param list<string> $failedRoots
     */
    public function __construct(
        public readonly string $id,
        public readonly array $paths,
        public readonly array $failedRoots,
        public readonly bool $shouldNarrow,
    ) {}
}
