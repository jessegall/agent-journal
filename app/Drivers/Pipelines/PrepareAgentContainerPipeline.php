<?php

declare(strict_types=1);

namespace App\Drivers\Pipelines;

use App\Bus\Contracts\PipelineDefinition;
use App\Bus\Pipelines\Support\Step;
use App\Docker\Dtos\CreatedContainer;
use App\Docker\Pipes\CheckMount;
use App\Docker\Pipes\CreateContainer;
use App\Drivers\AgentContainerPlan;
use App\Drivers\Pipes\AdoptAgentContainer;
use App\Drivers\Pipes\InspectAgentContainer;
use App\Drivers\Pipes\PrepareAgentContainer;

/** @implements PipelineDefinition<AgentContainerPlan, CreatedContainer> */
final readonly class PrepareAgentContainerPipeline implements PipelineDefinition
{
    public string $input = AgentContainerPlan::class;

    public string $output = CreatedContainer::class;

    public function pipes(): array
    {
        return [
            InspectAgentContainer::class,
            Step::conditional(
                fn (AgentContainerPlan $plan) => $plan->hasContainer(),
                then: AdoptAgentContainer::class,
                else: [PrepareAgentContainer::class, CreateContainer::class],
            ),
            CheckMount::class,
        ];
    }
}
