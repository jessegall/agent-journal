<?php

declare(strict_types=1);

namespace App\Processes\Data;

use Spatie\LaravelData\Data;

/**
 * What a clean removes, or removed: the runs, their parts and the bytes of stored output.
 */
final class CleanPreview extends Data
{
    /**
     * @param  list<string>  $runIds
     * @param  list<string>  $partRunIds
     */
    public function __construct(
        public readonly array $runIds,
        public readonly array $partRunIds,
        public readonly int $bytes,
        public readonly bool $isRemoved,
    ) {}
}
