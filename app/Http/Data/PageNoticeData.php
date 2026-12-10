<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Http\Enums\Icon;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A notice a page shows in place of its items, such as the notice of an empty list.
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
