<?php

declare(strict_types=1);

namespace App\Agents\Commands\FailAgentRestart;

use App\Agents\AgentProjectAssignment;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentRestart;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentRestartResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;

// ----------[ Resolver Scopes ]----------

#[Scoped(AgentRestart::class, [
    new IdScope(new EntryValue('command.restartId')),
])]

#[Scoped(Agent::class, [
    new IdScope(new EntryValue('found.agent_id')),
])]

// ----------[ Class ]----------

/**
 * Fails an open restart and gives the agent back the projects it had; the agent is locked before its restart.
 */
final readonly class FailAgentRestartHandler implements CommandHandler
{
    /**
     * @param  AgentRestartResolver<AgentRestart>  $found
     * @param  AgentResolver<Agent>  $agent
     * @param  AgentRestartResolver<AgentRestart>  $restart
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE)]
        private AgentRestartResolver $found,

        #[ResolvesAs(ModelResolver::ONE), Locked]
        private AgentResolver $agent,

        #[ResolvesAs(ModelResolver::ONE), Locked]
        private AgentRestartResolver $restart,

        // ----------[ Dependencies ]----------

        private AgentProjectAssignment $assignment,

    ) {}

    public function handle(FailAgentRestartCommand $command): void
    {
        $this->agent->resolve();
        $restart = $this->restart->resolve();

        if ($restart->stage->isOpen()) {
            $change = $restart->project_change;
            $restored = $change !== null && $this->assignment->restore($restart->agent_id, $change);
            $restart->fail($command->reason, $restored);
        }
    }
}
