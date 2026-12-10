<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Setups\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A button of a setup step: its label and the choice it makes, or no choice for one the page acts on itself.
 *
 * @deprecated
 */
#[TypeScript]
final class SetupActionData extends Data
{
    public function __construct(
        public readonly string $label,
        public readonly string|null $choice = null,
    ) {}
}
