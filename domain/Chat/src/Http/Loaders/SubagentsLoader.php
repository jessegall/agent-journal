<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Loaders;

use Domain\Chat\Data\AgentInput;
use Domain\Chat\Data\SubagentsData;
use Domain\Chat\Http\Support\AgentSubagentReader;

/**
 * The agents one agent dispatched, read when a branch of the subagent view unfolds.
 */
final readonly class SubagentsLoader
{
    public function __construct(private AgentSubagentReader $subagents) {}

    public function __invoke(AgentInput $input): SubagentsData
    {
        return $this->subagents->of($input->agentId);
    }
}
