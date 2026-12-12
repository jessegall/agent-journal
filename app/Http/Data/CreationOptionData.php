<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One option of a choice field: the value the form sends and the label it shows.
 */
#[TypeScript]
final class CreationOptionData extends JournalData
{
    public function __construct(
        public readonly string $value,
        public readonly string $label,
    ) {}
}
