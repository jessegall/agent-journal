<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Enums\ProjectUsageDoubt;
use Domain\Projects\Enums\ProjectUsageRole;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One place where a name is declared or used.
 */
#[TypeScript]
final class ProjectUsageData extends JournalData
{
    /**
     * @param  string  $path
     * @param  int  $line  counted from one
     * @param  string  $text  the line, or the part of it around the name
     * @param  list<int>  $marks  the first and the last place of the name in the text, counted as a browser counts
     * @param  ProjectUsageRole  $role
     * @param  Option<ProjectUsageDoubt>  $doubt
     */
    public function __construct(
        public readonly string $path,
        public readonly int $line,
        public readonly string $text,
        public readonly array $marks,
        public readonly ProjectUsageRole $role,
        public readonly Option $doubt = new None(),
    ) {}
}
