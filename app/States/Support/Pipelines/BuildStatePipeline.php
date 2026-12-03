<?php

declare(strict_types=1);

namespace App\States\Support\Pipelines;

use App\Bus\Contracts\PipelineDefinition;
use App\States\AgentState;
use App\States\Pipes\ConvertPropertyValues;
use App\States\Pipes\RestoreState;
use App\States\Support\StateLoading\StateArguments;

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
