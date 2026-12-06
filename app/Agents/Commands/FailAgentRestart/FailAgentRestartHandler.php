<?php

declare(strict_types=1);

namespace App\Agents\Commands\FailAgentRestart;

use App\Agents\AgentProjectAssignment;
use App\Agents\Models\Agent;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Locked;

/**
 * Fails an open restart and gives the agent back the projects it had; the agent is locked before its restart.
 */
final readonly class FailAgentRestartHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Locked]
        private AgentResolver $agent,

        // ----------[ Dependencies ]----------

        private AgentProjectAssignment $assignment,

    ) {}

    public function handle(FailAgentRestartCommand $command): void
    {
        $agent = $this->agent->resolve();
        $restart = $agent->restarts()->locked()->findOrFail($command->restartId);

        if ($restart->stage->isOpen()) {
            $change = $restart->project_change;
            $restored = $change !== null && $this->assignment->restore($restart->agent_id, $change);
            $restart->fail($command->reason, $restored);
        }
    }
}
