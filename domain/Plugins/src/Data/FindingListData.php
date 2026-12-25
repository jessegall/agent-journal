<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The findings a filter leaves by file, the way they are gone through, with the rule they are of when that is one.
 */
#[TypeScript]
final class FindingListData extends JournalData
{
    /**
     * @param  string  $pluginId
     * @param  string  $runId
     * @param  string  $title
     * @param  int  $count
     * @param  int  $total  all findings of the check
     * @param  FindingFilterData  $filter
     * @param  Option<FindingRuleData>  $rule
     * @param  list<FindingFileData>  $files
     * @param  int  $fileCount
     * @param  list<FindingGroupData>  $folders
     * @param  Option<string>  $firstId
     * @param  Option<OpenFindingData>  $open
     */
    public function __construct(
        #[Ulid]
        public readonly string $pluginId,
        #[Ulid]
        public readonly string $runId,
        public readonly string $title,
        public readonly int $count,
        public readonly int $total,
        public readonly FindingFilterData $filter,
        public readonly Option $rule,
        #[DataCollectionOf(FindingFileData::class)]
        public readonly array $files,
        public readonly int $fileCount,
        #[DataCollectionOf(FindingGroupData::class)]
        public readonly array $folders,
        public readonly Option $firstId,
        public readonly Option $open,
    ) {}
}
