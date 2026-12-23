<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One check run on its page: how it stands, its times, how far it came, and what it checked.
 */
#[TypeScript]
final class PluginRunPageData extends JournalData
{
    /**
     * @param  PluginOutcomeData  $outcome
     * @param  PluginRunTimesData  $times
     * @param  Option<PluginCoverageData>  $coverage  none for a run without a report
     * @param  list<PluginFactData>  $facts
     * @param  list<PluginFactData>  $details
     * @param  PluginRunActionsData  $actions
     */
    public function __construct(
        public readonly PluginOutcomeData $outcome,
        public readonly PluginRunTimesData $times,
        public readonly Option $coverage,
        #[DataCollectionOf(PluginFactData::class)]
        public readonly array $facts,
        #[DataCollectionOf(PluginFactData::class)]
        public readonly array $details,
        public readonly PluginRunActionsData $actions,
    ) {}
}
