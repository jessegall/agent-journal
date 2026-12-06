<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Contracts\RunningToolTracker as RunningToolsContract;
use App\Agents\Dtos\ToolLine;
use App\Agents\Models\AgentRunningTool;
use App\Resolvers\Agents\AgentRunningToolResolver;
use App\States\Data\StackTarget;
use App\Support\Resolver\Attributes\Locked;

/**
 * Keeps each agent's running tool call in its one row, which raises a fact on every write that changes it.
 */
final readonly class RunningToolTracker implements RunningToolsContract
{
    /**
     * @param  AgentRunningToolResolver<AgentRunningTool>  $tool
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private AgentRunningToolResolver $tool,

    ) {}

    public function started(StackTarget $target, ToolLine $line): void
    {
        $found = $this->tool->shownFor($target->agentId)->optional()->resolve();

        if ($found->isEmpty()) {
            AgentRunningTool::create($target->agentId, $line);

            return;
        }

        $tool = $found->get();

        $tool->start($line);
    }

    public function finished(StackTarget $target): void
    {
        $tool = $this->tool->shownFor($target->agentId)->optional()->resolve();
        $tool->forAll(static fn (AgentRunningTool $running) => $running->finish());
    }

    public function cleared(StackTarget $target): void
    {
        $tool = $this->tool->shownFor($target->agentId)->optional()->resolve();
        $tool->forAll(static fn (AgentRunningTool $running) => $running->clear());
    }
}
