<?php

declare(strict_types=1);

namespace App\Agents;

use App\Actors\Contracts\CurrentActor;
use App\Agents\Commands\DispatchSubagent\DispatchSubagentCommand;
use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Agents\Models\Agent;
use App\Agents\Support\AgentProfileProvider;
use App\Bus\CommandNesting;
use App\Bus\Contracts\CommandCreationAccess;
use App\Resolvers\Agents\AgentResolver;

/**
 * An agent whose dispatch is set on, by the owner or by its profile, dispatches subagents even where its profile grants
 * no agent creation: the dispatch and the start it yields pass; any other start keeps its profile's answer.
 */
final readonly class AgentCreationAccess implements CommandCreationAccess
{
    public function __construct(

        private CurrentActor $actors,
        private AgentProfileProvider $profiles,
        private CommandNesting $nesting,

    ) {}

    public function admitsPastProfile(string $command): bool
    {
        if ($this->hasNoDispatchAuthority($command)) {
            return false;
        }

        $caller = $this->actors->actor();
        $agent = AgentResolver::option($caller->id)->resolve()->get();

        $resource = $agent->loadMissing('liveSession')->asResource();
        $authorization = $this->profiles->profileAuthorizationOf($resource);

        return $agent->isDispatchSetOn($authorization);
    }

    /**
     * The dispatch itself, or the start a dispatch yields.
     */
    private function isDispatchStep(string $command): bool
    {
        if ($command === DispatchSubagentCommand::class) {
            return true;
        }

        return $command === StartAgentCommand::class && $this->nesting->isChildOf(DispatchSubagentCommand::class);
    }

    private function hasNoDispatchAuthority(string $command): bool
    {
        return ! $this->actors->startProfileAuthority()->isDefined() || ! $this->isDispatchStep($command);
    }
}
