<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\ChildPages\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class PagePanelData extends Data
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $component,
    ) {}
}
