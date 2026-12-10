<?php

declare(strict_types=1);

namespace App\Engine\Pages\Data;

use App\Engine\Pages\Enums\Icon;
use Spatie\LaravelData\Data;

/**
 * One item of a list page: its key, its label, the line under it, the address it opens and its icon.
 */
final class ListPageItemData extends Data
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string|null $line,
        public readonly string $href,
        public readonly Icon $icon,
    ) {}
}
