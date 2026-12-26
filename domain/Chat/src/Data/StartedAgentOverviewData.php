<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PanelItemData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A child agent at a glance: its report, the records it works on, what it wrote about them or else the newest it did,
 * and the work it was given.
 */
#[TypeScript]
final class StartedAgentOverviewData extends JournalData
{
    /**
     * @param  Option<string>  $reportHtml
     * @param  Option<string>  $work
     * @param  list<PanelItemData>  $records  those it works on now first
     * @param  list<StartedAgentLogLineData>  $log  the newest first
     * @param  list<StartedAgentActivityData>  $activity  the newest it did; none once it wrote in a log
     */
    public function __construct(
        public readonly Option $reportHtml,
        public readonly Option $work,
        #[DataCollectionOf(PanelItemData::class)]
        public readonly array $records,
        #[DataCollectionOf(StartedAgentLogLineData::class)]
        public readonly array $log,
        #[DataCollectionOf(StartedAgentActivityData::class)]
        public readonly array $activity,
    ) {}
}
