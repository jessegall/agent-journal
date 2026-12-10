<?php

declare(strict_types=1);

namespace App\Http\Data;

use Spatie\LaravelData\Data;

/**
 * The address of a list page without a record chosen.
 */
final class ListFiltersData extends Data
{
    public function __construct(
        public readonly string $listHref,
    ) {}
}
