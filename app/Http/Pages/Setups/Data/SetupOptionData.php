<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\Data;

use App\Http\Navigation\Enums\Icon;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One way on that a setup step offers as a card: the choice it makes, its icon, its title and the line under it.
 *
 * @deprecated
 */
#[TypeScript]
final class SetupOptionData extends Data
{
    public function __construct(
        public readonly string $choice,
        public readonly Icon $icon,
        public readonly string $title,
        public readonly string $line,
    ) {}
}
