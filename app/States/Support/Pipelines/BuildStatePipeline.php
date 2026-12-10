<?php

declare(strict_types=1);

namespace App\States\Support\Pipelines;

use App\Bus\Contracts\PipelineDefinition;
use App\States\AgentState;
use App\States\Pipes\ConvertPropertyValue;
use App\States\Pipes\RestoreState;
use App\States\Support\StateLoading\StateArgumentList;

/**
 * Restores a state from its saved values: cast them, then make the state without its constructor, write its values
 * into it and give it its collaborators.
 *
 * @implements PipelineDefinition<StateArgumentList, AgentState>
 *
 * @deprecated
 */
final readonly class BuildStatePipeline implements PipelineDefinition
{
    public string $input = StateArgumentList::class;

    public string $output = AgentState::class;

    public function pipes(): array
    {
        return [
            ConvertPropertyValue::class,
            RestoreState::class,
        ];
    }
}
