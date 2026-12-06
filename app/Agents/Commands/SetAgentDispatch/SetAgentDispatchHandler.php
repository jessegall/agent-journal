<?php

declare(strict_types=1);

namespace App\Agents\Commands\SetAgentDispatch;

use App\Access\Exceptions\ActorNotAllowed;
use App\Access\JournalAdmission;
use App\Agents\Exceptions\DispatchSettingRefused;
use App\Agents\Models\Agent;
use App\Agents\Support\AgentProfileProvider;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;

#[Scoped(Agent::class, [new IdScope(new EntryValue('command.agentId'))])]
final readonly class SetAgentDispatchHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(
        private AgentProfileProvider $profiles,
        private JournalAdmission $owners,
        #[Locked]
        #[ResolvesAs(ModelResolver::ONE)]
        private AgentResolver $agent,
    ) {}

    /**
     * The owner's setting, weighed against the profile the agent runs on now, or would start on while idle.
     *
     * @throws ActorNotAllowed when anyone but the installation's owner asks
     * @throws DispatchSettingRefused
     */
    public function handle(SetAgentDispatchCommand $command): void
    {
        if (! $this->owners->isOwner($command->dispatchedBy())) {
            throw ActorNotAllowed::asNonOwner();
        }

        $agent = $this->agent->resolve();
        $agent->setDispatch($command->setting, $command->isEnabled, $this->profiles->profileAuthorizationOf($agent));
    }
}
