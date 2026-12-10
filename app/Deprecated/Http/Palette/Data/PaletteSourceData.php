<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Palette\Data;

use App\Engine\Pages\Enums\Icon;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One source the palette may search, as its filter menu shows it: the key, the label, both together and its icon.
 *
 * @deprecated
 */
#[TypeScript]
final class PaletteSourceData extends Data
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $display,
        public readonly Icon $icon,
    ) {}
}
