<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A problem the check found in a script: the line it is on, none for the whole script, and what is wrong.
 */
#[TypeScript]
final class ScriptProblemData extends JournalData
{
    /**
     * @param  int  $line
     * @param  int  $column
     * @param  int  $length
     * @param  string  $message
     * @param  Option<ScriptFixData>  $fix
     */
    public function __construct(
        public readonly int $line,
        public readonly int $column,
        public readonly int $length,
        public readonly string $message,
        public readonly Option $fix = new None(),
    ) {}
}
