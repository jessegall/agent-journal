<?php

declare(strict_types=1);

namespace Domain\Plans\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat\ChatDomain;
use Domain\Chat\Concerns\MarksRecord;
use Domain\Chat\Dto\RecordLine;
use Domain\Plans\Marks\CreatedPlanMark;
use Domain\Plans\Mcp\Tools\CreatePlanTool;
use Domain\Plans\Models\Plan;
use Override;

/**
 * Writes in the chat of the run that a plan was created, with the title of the plan, which opens it.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class MarkNewPlan implements Job
{
    use MarksRecord;

    /**
     * @param  string  $planId
     * @param  Option<RunOrigin>  $origin  the run behind the request; none outside a run
     */
    public function __construct(public string $planId, public Option $origin = new None()) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): Option
    {
        return Plan::findById($this->planId)->map(self::lineOf(...));
    }

    /**
     * The line of the plan, under its title.
     */
    private static function lineOf(Plan $plan): RecordLine
    {
        return self::lineAbout(RecordReference::of($plan), $plan->title, CreatePlanTool::class, CreatedPlanMark::KEY);
    }
}
