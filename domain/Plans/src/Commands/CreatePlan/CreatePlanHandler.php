<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\CreatePlan;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Sessions\CurrentRun;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Jobs\MarkNewPlan;
use Domain\Plans\Models\Plan;
use Generator;

#[Handles(CreatePlanCommand::class)]
final readonly class CreatePlanHandler extends CommandHandler
{
    public function __construct(private CurrentRun $run) {}

    /**
     * Creates the plan with the next number, and marks it in the chat its writer works in.
     *
     * @param  Actor  $actor
     * @param  CreatePlanData  $data
     * @return Generator<int, Job, mixed, Plan>
     */
    public function handle(Actor $actor, CreatePlanData $data): Generator
    {
        $plan = Plan::create($actor, $data);

        yield new MarkNewPlan($plan->id, $this->run->origin());

        return $plan;
    }
}
