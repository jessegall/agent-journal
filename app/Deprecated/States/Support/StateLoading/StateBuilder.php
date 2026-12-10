<?php

declare(strict_types=1);

namespace App\Deprecated\States\Support\StateLoading;

use App\Deprecated\Bus\Pipelines\Support\PipelineRunner;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Exceptions\StateValuesRefused;
use App\Deprecated\States\StateLoading\RegisteredStateType;
use App\Deprecated\States\Support\Pipelines\BuildStatePipeline;
use App\Deprecated\States\Support\StateLoading\StateArgumentList;

/**
 * Restores every saved state from its saved values through BuildStatePipeline; a new state is made from its start
 * payload by States instead.
 *
 * @deprecated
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
        return $this->pipelines->run(BuildStatePipeline::class, new StateArgumentList($type, $values), AgentState::class);
    }
}
