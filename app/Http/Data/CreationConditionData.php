<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The value another field of a form has while a field can be used.
 */
#[TypeScript]
final class CreationConditionData extends JournalData
{
    public function __construct(
        public readonly string $field,
        public readonly string $value,
    ) {}
}
