<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One line of a file that holds the text searched for.
 */
#[TypeScript]
final class ProjectTextMatchData extends JournalData
{
    /**
     * @param  string  $path
     * @param  int  $line  counted from one
     * @param  string  $text  the line, or the part of it around the first match
     * @param  list<int>  $marks  the first and the last place of each match in the text, counted as a browser counts
     */
    public function __construct(
        public readonly string $path,
        public readonly int $line,
        public readonly string $text,
        public readonly array $marks,
    ) {}
}
