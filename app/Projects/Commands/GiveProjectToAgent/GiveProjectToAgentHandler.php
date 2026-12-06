<?php

declare(strict_types=1);

namespace App\Projects\Commands\GiveProjectToAgent;

use App\Agents\AgentProjectAssignment;
use App\Agents\Commands\RestartAgent\RestartAgentCommand;
use App\Agents\Enums\RestartSetting;
use App\Agents\Models\Agent;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Generator;

/**
 * Locks the agent, then it works in the project too, in the mode given, beside the projects it already has; a project
 * without a ready folder is refused.
 */
// ----------[ Resolver Scopes ]----------

#[Scoped(Agent::class, [
    new IdScope(new EntryValue('command.agentId')),
])]

// ----------[ Attributes ]----------

#[AtomicChildren('The new project and the restart that takes it commit together.')]
final readonly class GiveProjectToAgentHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Locked]
        private AgentResolver $agent,

        // ----------[ Dependencies ]----------

        private AgentProjectAssignment $assignment,

    ) {}

    /**
     * The agent works in the project too; a running agent restarts to take it.
     *
     * @return Generator<int, RestartAgentCommand>
     */
    public function handle(GiveProjectToAgentCommand $command): Generator
    {
        $agent = $this->agent->resolve();

        if ($this->assignment->give($agent, $command->projectId, $command->mode)) {
            yield new RestartAgentCommand($agent->id, [RestartSetting::Projects]);
        }
    }
}
