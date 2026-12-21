<?php

declare(strict_types=1);

namespace Domain\Plans\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Plans\Marks\CreatedPlanMark;
use Domain\Plans\Mcp\Tools\CreatePlanTool;
use Domain\Plans\Models\Plan;

/**
 * Writes in the chat of the run that a plan was created, with the title of the plan, which opens it.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class MarkNewPlan implements Job
{
    /**
     * @param  string  $planId
     * @param  Option<RunOrigin>  $origin  the run behind the request; none outside a run
     */
    public function __construct(public string $planId, public Option $origin = new None()) {}

    /**
     * Writes the mark; nothing for a plan made outside a run, or one that is gone.
     */
    public function handle(ChatApi $chat): void
    {
        foreach ($this->origin as $origin) {
            foreach (Plan::query()->whereKey($this->planId)->option() as $plan) {
                $chat->mark(
                    $origin,
                    self::class,
                    CreatePlanTool::class,
                    $plan->id,
                    CreatedPlanMark::KEY,
                    $plan->title,
                    openedRecord: new Some(RecordReference::of($plan)),
                );
            }
        }
    }
}
