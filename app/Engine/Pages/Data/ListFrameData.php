<?php

declare(strict_types=1);

namespace App\Engine\Pages\Data;

use Spatie\LaravelData\Data;

/**
 * What a list page shows around its items: its title and the notice of an empty list.
 */
final class ListFrameData extends Data
{
    public function __construct(
        public readonly string $title,
        public readonly PageNoticeData $empty,
    ) {}
}
