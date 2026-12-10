<?php

declare(strict_types=1);

namespace App\Http\Data;

use Spatie\LaravelData\Data;
use App\Http\Data\PageNoticeData;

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
