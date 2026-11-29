<?php

declare(strict_types=1);

namespace App\Pipelines;

use App\Bus\Contracts\PipelineDefinition;
use App\Pipes\StateLoading\ConvertPropertyValues;
use App\Pipes\StateLoading\RestoreState;
use App\Stacks\AgentState;
use App\Support\StateLoading\StateArguments;

/**
 * Restores a state from its saved values: cast them, then make the state without its constructor, write its values
 * into it and give it its collaborators.
 *
 * @implements PipelineDefinition<StateArguments, AgentState>
 */
final readonly class BuildStatePipeline implements PipelineDefinition
{
    public string $input = StateArguments::class;

    public string $output = AgentState::class;

    public function pipes(): array
    {
        return [
            ConvertPropertyValues::class,
            RestoreState::class,
        ];
    }
}
