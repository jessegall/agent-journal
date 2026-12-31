<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The files whose names answer a search, the best first.
 */
#[TypeScript]
final class ProjectNamesData extends JournalData
{
    /**
     * @param  list<ProjectFoundFileData>  $files
     * @param  int  $more  how many files answer after these
     * @param  int  $listed  how many files are listed so far
     * @param  bool  $isReading  whether the list is not whole yet
     * @param  bool  $isCut  whether a limit left files out
     * @param  bool  $isRestarted  whether these are the first rows again, as the list changed
     * @param  Option<string>  $next  where the next rows begin, when there are more
     */
    public function __construct(
        #[DataCollectionOf(ProjectFoundFileData::class)]
        public readonly array $files,
        public readonly int $more,
        public readonly int $listed,
        public readonly bool $isReading,
        public readonly bool $isCut,
        public readonly bool $isRestarted,
        public readonly Option $next = new None(),
    ) {}
}
