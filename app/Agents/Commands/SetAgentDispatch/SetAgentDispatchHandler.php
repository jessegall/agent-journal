<?php

declare(strict_types=1);

namespace App\Agents\Commands\SetAgentDispatch;

use App\Access\Exceptions\ActorNotAllowed;
use App\Access\JournalAdmission;
use App\Agents\Exceptions\DispatchSettingRefused;
use App\Agents\Models\Agent;
use App\Agents\Support\AgentProfiles;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Resolver;

final readonly class SetAgentDispatchHandler implements CommandHandler
{
    public function __construct(
        private AgentProfiles $profiles,
        private JournalAdmission $owners,
        #[Resolver(lock: true)]
        private AgentResolver $agentResolver,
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

        $agent = $this->agentResolver->forSettings($command->agentId)->one()->resolve();
        $agent->setDispatch($command->setting, $command->isEnabled, $this->profiles->profileAuthorizationOf($agent));
    }
}
