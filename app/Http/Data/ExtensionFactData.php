<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One fact about a version before the yes, such as where it comes from.
 */
#[TypeScript]
final class ExtensionFactData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string $value,
    ) {}
}
