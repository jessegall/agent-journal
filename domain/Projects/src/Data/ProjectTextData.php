<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What one slice of a search for text found.
 */
#[TypeScript]
final class ProjectTextData extends JournalData
{
    /**
     * @param  list<ProjectTextMatchData>  $matches
     * @param  int  $searched  how many files are read so far
     * @param  int  $total  how many files are searched in all
     * @param  int  $skipped  how many files of this slice were too large or no text
     * @param  bool  $isReading  whether the list of files is not whole yet
     * @param  bool  $isCut  whether a limit left files out
     * @param  Option<string>  $next  where the search goes on
     */
    public function __construct(
        #[DataCollectionOf(ProjectTextMatchData::class)]
        public readonly array $matches,
        public readonly int $searched,
        public readonly int $total,
        public readonly int $skipped,
        public readonly bool $isReading,
        public readonly bool $isCut,
        public readonly Option $next = new None(),
    ) {}
}
