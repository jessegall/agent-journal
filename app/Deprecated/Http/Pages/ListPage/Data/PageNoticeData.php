<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\ListPage\Data;

use App\Engine\Pages\Enums\Icon;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a page shows while it has no rows, or in its reader while none is chosen: an icon, a title and a line.
 *
 * @deprecated
 */
#[TypeScript]
final class PageNoticeData extends Data
{
    public function __construct(
        public readonly Icon $icon,
        public readonly string $title,
        public readonly string $text,
    ) {}
}
