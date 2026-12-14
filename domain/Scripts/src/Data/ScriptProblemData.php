<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A problem the check found in a script: the line it is on, none for the whole script, and what is wrong.
 */
#[TypeScript]
final class ScriptProblemData extends JournalData
{
    public function __construct(
        public readonly int $line,
        public readonly int $column,
        public readonly int $length,
        public readonly string $message,
        public readonly ScriptFixData|null $fix = null,
    ) {}
}
