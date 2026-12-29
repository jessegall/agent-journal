<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One row of the menu as it will be, marked when the version brings it.
 */
#[TypeScript]
final class ExtensionMenuPreviewData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly bool $isNew = false,
        public readonly bool $startsBlock = false,
    ) {}
}
