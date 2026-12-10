<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\RunOutcome\Resolvers;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Requests\Processes\RunPageRequest;
use App\Deprecated\Processes\Concerns\ResolvesRunOutcomeSummaries;
use App\Deprecated\Processes\Data\RunOutcomeSummaryData;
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
    use ResolvesRunOutcomeSummaries;

    public function __construct(
        private readonly CurrentActor $actors,
        private readonly RunPageRequest $request,
    ) {}

    protected function resolveValue(): RunOutcomeSummaryData|Optional
    {
        $runId = $this->request->runId();
        $summary = self::outcomeSummaryFor($runId, $this->actors->actor());

        return $summary->getOrElse(Optional::create());
    }
}
