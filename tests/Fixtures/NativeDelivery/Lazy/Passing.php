<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Lazy;

use Illuminate\Support\Collection;
use Spatie\LaravelData\Lazy;

/**
 * Reads the names inside the lazy callback, only when the value is asked for.
 */
final class Passing
{
    /** @param Collection<int, string> $names */
    public function names(Collection $names): Lazy
    {
        return Lazy::create(fn () => $names->sort());
    }
}
