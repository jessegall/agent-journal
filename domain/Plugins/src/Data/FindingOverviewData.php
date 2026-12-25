<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a check found, counted by rule and by folder and narrowed by the filter of the address, with the files or the
 * few findings themselves.
 */
#[TypeScript]
final class FindingOverviewData extends JournalData
{
    /**
     * @param  string  $runId
     * @param  Option<string>  $endedAt
     * @param  FindingTotalsData  $totals
     * @param  FindingFilterData  $filter
     * @param  int  $listed  how many the filter leaves
     * @param  int  $listedFiles
     * @param  bool  $isByFile
     * @param  list<FindingChoiceData>  $ruleChoices
     * @param  list<FindingChoiceData>  $folderChoices
     * @param  list<FindingGroupData>  $byRule
     * @param  list<FindingGroupData>  $byFolder
     * @param  list<FindingLocationData>  $newest  the first new ones
     * @param  list<FindingLocationData>  $all  all of them, when they are few
     * @param  list<FindingFileData>  $files
     */
    public function __construct(
        #[Ulid]
        public readonly string $runId,
        public readonly Option $endedAt,
        public readonly FindingTotalsData $totals,
        public readonly FindingFilterData $filter,
        public readonly int $listed,
        public readonly int $listedFiles,
        public readonly bool $isByFile,
        #[DataCollectionOf(FindingChoiceData::class)]
        public readonly array $ruleChoices,
        #[DataCollectionOf(FindingChoiceData::class)]
        public readonly array $folderChoices,
        #[DataCollectionOf(FindingGroupData::class)]
        public readonly array $byRule,
        #[DataCollectionOf(FindingGroupData::class)]
        public readonly array $byFolder,
        #[DataCollectionOf(FindingLocationData::class)]
        public readonly array $newest,
        #[DataCollectionOf(FindingLocationData::class)]
        public readonly array $all,
        #[DataCollectionOf(FindingFileData::class)]
        public readonly array $files,
    ) {}
}
