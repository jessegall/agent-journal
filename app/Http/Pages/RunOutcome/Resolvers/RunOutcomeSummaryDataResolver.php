<?php

declare(strict_types=1);

namespace App\Http\Pages\RunOutcome\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Processes\RunPageRequest;
use App\Processes\Data\RunOutcomeSummaryData;
use App\Processes\Repositories\Support\RunOutcomeSummaryReader;
use Illuminate\Container\Attributes\Scoped;
use Spatie\LaravelData\Optional;

/**
 * The safe summary of the run the outcome page names; none once the reader may no longer hear of it.
 *
 * @extends PageDataResolver<RunOutcomeSummaryData|Optional>
 */
#[Scoped]
final class RunOutcomeSummaryDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly RunOutcomeSummaryReader $summaries,
        private readonly RunPageRequest $request,
    ) {}

    protected function resolveValue(): RunOutcomeSummaryData|Optional
    {
        return $this->summaries->summaryOf($this->request->runId())->getOrElse(Optional::create());
    }
}
