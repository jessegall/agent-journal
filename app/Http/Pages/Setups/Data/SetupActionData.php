<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A button of a setup step: its label and the choice it makes, or no choice for one the page acts on itself.
 */
#[TypeScript]
final class SetupActionData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string|null $choice = null,
    ) {}
}
