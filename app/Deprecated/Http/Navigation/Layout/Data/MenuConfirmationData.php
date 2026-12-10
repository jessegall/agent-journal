<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation\Layout\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The question an item asks before it acts, and the label of the button that confirms it.
 *
 * @deprecated
 */
#[TypeScript]
final class MenuConfirmationData extends Data
{
    public function __construct(
        public readonly string $question,
        public readonly string $confirmLabel,
    ) {}
}
