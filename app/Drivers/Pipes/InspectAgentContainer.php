<?php

declare(strict_types=1);

namespace App\Drivers\Pipes;

use App\Bus\Contracts\Pipe;
use App\Docker\Contracts\DockerApi;
use App\Drivers\AgentContainerPlan;
use App\Drivers\Enums\AgentContainerAccess;
use App\Drivers\TurnStartUncertain;

final readonly class InspectAgentContainer implements Pipe
{
    public function __construct(private DockerApi $docker) {}

    public function handle(AgentContainerPlan $plan): AgentContainerPlan
    {
        $turn = $plan->turn;
        $found = $this->docker->findContainer($turn->container_id ?? $turn->container_name);

        if ($found !== null) {
            $plan->recordInspection($found);

            return $plan;
        }

        if ($turn->container_id !== null || $turn->start_claimed_at !== null || $turn->prompt_accepted_at !== null) {
            throw TurnStartUncertain::forTurn($turn->id, 'its recorded container is missing');
        }

        if ($plan->access !== AgentContainerAccess::Create) {
            throw TurnStartUncertain::forTurn($turn->id, 'its earlier creation outcome is unknown');
        }

        return $plan;
    }
}
