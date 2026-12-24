<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How far a check came: the rules that judged every file, those it could not judge for some file, and those that do
 * not count for this project.
 */
#[TypeScript]
final class PluginCoverageData extends JournalData
{
    /**
     * @param  list<string>  $checked
     * @param  int  $missed  how many rules were not checked for every file
     * @param  int  $missedFiles  how many files no rule could look at
     * @param  list<PluginMissedFilesData>  $skippedFiles
     * @param  list<PluginSkippedRuleData>  $skipped
     * @param  list<PluginSkippedRuleData>  $leftOut
     */
    public function __construct(
        public readonly array $checked,
        public readonly int $missed,
        public readonly int $missedFiles,
        #[DataCollectionOf(PluginMissedFilesData::class)]
        public readonly array $skippedFiles,
        #[DataCollectionOf(PluginSkippedRuleData::class)]
        public readonly array $skipped,
        #[DataCollectionOf(PluginSkippedRuleData::class)]
        public readonly array $leftOut,
    ) {}
}
