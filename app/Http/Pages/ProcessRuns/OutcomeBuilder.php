<?php

declare(strict_types=1);

namespace App\Http\Pages\ProcessRuns;

use App\Web\Creation\SurfaceContext;

use App\Http\Pages\ProcessRuns\ProcessRunsOutcome;
use App\Http\Pages\ProcessRuns\Outcome as RunOutcomePageData;
use App\Http\Requests\Processes\RunPageRequest;
use App\Processes\Data\RunOutcomeData;
use App\Processes\Data\RunOutcomeSummaryData;
use App\Processes\Resolvers\Support\RunOutcomeSummaries;
use App\Reads\PageFormRequests;
use App\Web\Creation\Contracts\ContextPageBuilder;
use Spatie\LaravelData\Optional;

/**
 * A run's outcome-only page, where a run notification leads: its safe summary, or nothing once the reader may no
 * longer hear of it.
 */
final readonly class OutcomeBuilder implements ContextPageBuilder
{
    public function __construct(
        private PageFormRequests $requests,
        private RunOutcomeSummaries $summaries,
        private ProcessRunsOutcome $layout,
    ) {}

    public function build(SurfaceContext $context): RunOutcomePageData
    {
        $visit = $context->visit();

        $input = $this->requests->forVisit(RunPageRequest::class, $visit);

        $runId = $input->runId();

        $outcome = RunOutcomeData::build()
            ->runId($runId)
            ->summary(
                $this->summaries->summaryOf($runId)
                    ->map(fn (RunOutcomeSummaryData $summary) => $summary)
                    ->getOrElse(Optional::create()),
            )
            ->finish();

        return RunOutcomePageData::build()->shown($this->layout->of($outcome))->finish();
    }
}
