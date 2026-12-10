<?php

declare(strict_types=1);

namespace App\Http\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A link a page offers, such as one of its views or filters: its label, where it goes and whether it is the one shown.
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
