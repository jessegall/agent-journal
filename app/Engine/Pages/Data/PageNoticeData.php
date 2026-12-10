<?php

declare(strict_types=1);

namespace App\Engine\Pages\Data;

use App\Engine\Pages\Enums\Icon;
use Spatie\LaravelData\Data;

/**
 * A notice a page shows in place of its items, such as the notice of an empty list.
 */
final class PageNoticeData extends Data
{
    public function __construct(
        public readonly Icon $icon,
        public readonly string $title,
        public readonly string $text,
    ) {}
}
