<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use Spatie\LaravelData\Data;

/**
 * A group of the side navigation, such as Work: its key and its label.
 */
final class NavigationGroupData extends Data
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
    ) {}
}
