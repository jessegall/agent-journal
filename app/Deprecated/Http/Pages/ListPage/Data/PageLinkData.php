<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\ListPage\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One view or filter of a list page, such as Runs beside Sequences or whose runs it shows: its label, its address,
 * and whether it is the one shown.
 *
 * @deprecated
 */
#[TypeScript]
final class PageLinkData extends Data
{
    public function __construct(
        public readonly string $label,
        public readonly string $href,
        public readonly bool $isCurrent,
    ) {}
}
