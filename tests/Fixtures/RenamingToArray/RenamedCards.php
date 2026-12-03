<?php

declare(strict_types=1);

namespace Tests\Fixtures\RenamingToArray;

use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;

/**
 * A card renamed by attribute passes; the same card renamed by hand in toArray() is listed.
 */
final class RenamedCards extends Data
{
    public function __construct(
        #[MapOutputName('doc_id')]
        public readonly int $number,
    ) {}
}
