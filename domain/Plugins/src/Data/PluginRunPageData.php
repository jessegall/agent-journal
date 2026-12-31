<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One check run on its page: how it stands, its times, how far it came, and what it checked.
 */
#[TypeScript]
final class PluginRunPageData extends JournalData
{
    /**
     * @param  string  $pluginId
     * @param  string  $runId
     * @param  PluginOutcomeData  $outcome
     * @param  PluginRunTimesData  $times
     * @param  Option<CheckProgressData>  $progress  none before its files are copied
     * @param  Option<string>  $filesLabel  how many files it judges, in words; none before they are known
     * @param  Option<string>  $stage  what a running scan does with the files, such as reading them
     * @param  Option<int>  $copyPercentage  how much of the folder its machine copied, while it does
     * @param  CheckProgressData  $rules
     * @param  CheckProgressData  $files
     * @param  list<string>  $missedFolders
     * @param  Option<PluginCoverageData>  $coverage  none for a run without a report
     * @param  list<PluginCheckLineData>  $lastChecks  only for a check that found nothing
     * @param  list<PluginFactData>  $facts
     * @param  list<PluginFactData>  $details
     * @param  PluginRunActionsData  $actions
     */
    public function __construct(
        #[Ulid]
        public readonly string $pluginId,
        #[Ulid]
        public readonly string $runId,
        public readonly PluginOutcomeData $outcome,
        public readonly PluginRunTimesData $times,
        public readonly Option $progress,
        public readonly Option $filesLabel,
        public readonly Option $stage,
        public readonly Option $copyPercentage,
        public readonly CheckProgressData $rules,
        public readonly CheckProgressData $files,
        public readonly array $missedFolders,
        public readonly Option $coverage,
        #[DataCollectionOf(PluginCheckLineData::class)]
        public readonly array $lastChecks,
        #[DataCollectionOf(PluginFactData::class)]
        public readonly array $facts,
        #[DataCollectionOf(PluginFactData::class)]
        public readonly array $details,
        public readonly PluginRunActionsData $actions,
    ) {}
}
