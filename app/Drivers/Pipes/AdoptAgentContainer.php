<?php

declare(strict_types=1);

namespace App\Drivers\Pipes;

use App\Agents\Exceptions\StartRefused;
use App\Bus\Contracts\Pipe;
use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\Container;
use App\Docker\Dtos\CreatedContainer;
use App\Drivers\AgentContainerPlan;
use App\Drivers\AgentContainerService;
use App\Drivers\TurnStartUncertain;

final readonly class AdoptAgentContainer implements Pipe
{
    public function __construct(private DockerApi $docker) {}

    public function handle(AgentContainerPlan $plan): CreatedContainer
    {
        $found = $plan->inspection();
        $turn = $plan->turn;

        if ($found === null) {
            throw TurnStartUncertain::forTurn($turn->id, 'the inspected container is missing');
        }

        if (! $found->hasLabel(AgentContainerService::TURN_LABEL, $turn->id)
            || ! $found->hasLabel(AgentContainerService::SESSION_LABEL, $plan->session->id)
            || ($turn->container_id !== null && $turn->container_id !== $found->id)) {
            throw StartRefused::foreignContainer($turn->container_name);
        }

        $digest = $plan->start->digest();

        if ($turn->container_start_digest !== $digest || ! $found->matchesStart($digest)) {
            if ($found->isRunning()) {
                $this->docker->stopContainer($found->id);
            }

            throw StartRefused::changedContainer($turn->container_name);
        }

        $container = new Container($found->id, $turn->container_name);

        return new CreatedContainer($container, $plan->start);
    }
}
