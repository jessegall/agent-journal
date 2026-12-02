<?php

declare(strict_types=1);

namespace App\Processes\Resolvers;

use App\Http\Requests\Processes\RunOutcomeRequest;
use App\Processes\Data\RunOutcomeSummaryData;
use App\Processes\Lookups\Support\RunOutcomeSummaries;
use App\Resolvers\Resolver;

/**
 * The safe summary of the run the outcome page names; none once the reader may no longer hear of it.
 *
 * @extends Resolver<RunOutcomeSummaryData|null>
 */
final class RunOutcomeSummaryResolver extends Resolver
{
    public function __construct(
        private readonly RunOutcomeSummaries $summaries,
        private readonly RunOutcomeRequest $request,
    ) {}

    public function resolve(): RunOutcomeSummaryData|null
    {
        return $this->summaries->summaryOf($this->request->runId())->getOrElse(null);
    }
}
