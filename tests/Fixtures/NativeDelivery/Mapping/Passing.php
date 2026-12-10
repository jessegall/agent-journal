<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Mapping;

use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;

/**
 * Renames its number with #[MapOutputName].
 */
final class Passing extends Data
{
    public function __construct(
        #[MapOutputName('record_number')]
        public readonly int $number,
    ) {}
}
