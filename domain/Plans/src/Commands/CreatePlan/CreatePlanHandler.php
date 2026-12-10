<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\CreatePlan;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Models\Plan;

#[Handles(CreatePlanCommand::class)]
final readonly class CreatePlanHandler extends CommandHandler
{
    /**
     * Creates the plan with the next number.
     */
    public function handle(Actor $actor, CreatePlanData $data): Plan
    {
        return Plan::create($actor, $data);
    }
}
