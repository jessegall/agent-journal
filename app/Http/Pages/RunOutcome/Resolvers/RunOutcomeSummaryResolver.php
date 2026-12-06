<?php

declare(strict_types=1);

namespace App\Http\Pages\RunOutcome\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Processes\RunPageRequest;
use App\Processes\Data\RunOutcomeSummaryData;
use App\Processes\Repositories\Support\RunOutcomeSummaries;
use Illuminate\Container\Attributes\Scoped;
use Spatie\LaravelData\Optional;

/**
 * The safe summary of the run the outcome page names; none once the reader may no longer hear of it.
 *
 * @extends Resolver<RunOutcomeSummaryData|Optional>
 */
#[Scoped]
final class RunOutcomeSummaryResolver extends Resolver
{
    public function __construct(
        private readonly RunOutcomeSummaries $summaries,
        private readonly RunPageRequest $request,
    ) {}

    protected function resolveValue(): RunOutcomeSummaryData|Optional
    {
        return $this->summaries->summaryOf($this->request->runId())->getOrElse(Optional::create());
    }
}
