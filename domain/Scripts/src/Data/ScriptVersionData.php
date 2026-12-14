<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One version of a script as its Versions panel shows it: its number, who saved it and when, its text and the text of the
 * version before it.
 */
#[TypeScript]
final class ScriptVersionData extends JournalData
{
    public function __construct(
        public readonly int $number,
        public readonly string $savedBy,
        public readonly string|null $savedAt,
        public readonly string $source,
        public readonly string $sourceBefore,
        public readonly bool $isCurrent,
    ) {}
}
