<?php

declare(strict_types=1);

namespace App\States\Support\StateLoading;

use App\States\AgentState;
use App\States\Exceptions\StateValuesRefused;
use App\States\StateLoading\RegisteredStateType;
use App\States\Support\Pipelines\BuildStatePipeline;
use App\Support\Pipelines\Support\PipelineRunner;

/**
 * Restores every saved state from its saved values through BuildStatePipeline; a new state is made from its start
 * payload by States instead.
 */
final readonly class StateBuilder
{
    public function __construct(private PipelineRunner $pipelines) {}

    /**
     * @param  array<string, mixed>  $values
     *
     * @throws StateValuesRefused when a saved value is not of its declared type
     */
    public function restore(RegisteredStateType $type, array $values): AgentState
    {
        return $this->pipelines->run(BuildStatePipeline::class, new StateArguments($type, $values), AgentState::class);
    }
}
