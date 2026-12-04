<?php

declare(strict_types=1);

namespace App\Http\Palette\Data;

use App\Http\Navigation\Enums\Icon;
use App\Search\Dtos\DeclaredSearchable;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One source the palette may search, as its filter menu shows it: the key, the label, both together and its icon.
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

    public static function fromDeclared(DeclaredSearchable $source): self
    {
        return new self($source->qualifiedKey, $source->label(), $source->display(), $source->searchable->icon);
    }
}
