<?php

declare(strict_types=1);

namespace App\Agents\Commands\FailAgentRestart;

use App\Agents\Commands\KeepAgentProjects\KeepAgentProjectsCommand;
use App\Agents\Models\Agent;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Generator;

/**
 * Fails an open restart and gives the agent back the projects it had; the agent is locked before its restart.
 */
#[Atomic]
final readonly class FailAgentRestartHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private AgentResolver $agent,

    ) {}

    /**
     * Answers whether the agent's projects were put back, so its session has to follow them again.
     *
     * @return Generator<int, KeepAgentProjectsCommand, mixed, bool>
     */
    public function handle(FailAgentRestartCommand $command): Generator
    {
        $agent = $this->agent->resolve();

        $restart = $agent->getAgentRestart($command->restartId);

        if (! $restart->stage->isOpen()) {
            return false;
        }

        $change = $restart->project_change;
        $isRestorable = $change !== null && ! $agent->hasChangedProjectRevision($change);

        if ($isRestorable) {
            yield new KeepAgentProjectsCommand($agent->id, $change->previous);
        }

        $restart->fail($command->reason, $isRestorable);

        return $isRestorable;
    }
}
