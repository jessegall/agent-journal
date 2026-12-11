<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Lazy;

use Illuminate\Support\Collection;
use Spatie\LaravelData\Lazy;

/**
 * Reads the names before the lazy value is declared, so leaving the value out still pays for the read.
 */
final class EagerLazy
{
    /** @param Collection<int, string> $names */
    public function names(Collection $names): Lazy
    {
        $sorted = $names->sort();

        return Lazy::create(fn () => $sorted);
    }
}
