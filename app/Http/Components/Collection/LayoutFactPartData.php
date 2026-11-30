<?php

declare(strict_types=1);

namespace App\Http\Components\Collection;

use App\Web\Creation\Buildable;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One piece of a fact's value: its label, and the page it opens when the viewer may open it.
 */
#[TypeScript]
final class LayoutFactPartData extends Data
{
    /** @use Buildable<LayoutFactPartDataFields> */
    use Buildable;

    protected const string FIELDS = LayoutFactPartDataFields::class;

    public function __construct(
        public readonly string $label,
        public readonly string|Optional $href = new Optional(),
    ) {}
}
