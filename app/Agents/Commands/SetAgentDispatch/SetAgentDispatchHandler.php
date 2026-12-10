<?php

declare(strict_types=1);

namespace App\Agents\Commands\SetAgentDispatch;

use App\Agents\Exceptions\DispatchSettingRefused;
use App\Agents\Models\Agent;
use App\Agents\Support\AgentProfileProvider;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;

/**
 * @deprecated
 */
final readonly class SetAgentDispatchHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('liveSession')]
        private AgentResolver $agent,

        // ----------[ Dependencies ]----------

        private AgentProfileProvider $profiles,

    ) {}

    /**
     * The owner's setting, weighed against the profile the agent runs on now, or would start on while idle.
     *
     * @throws DispatchSettingRefused
     */
    public function handle(SetAgentDispatchCommand $command): void
    {
        $agent = $this->agent->byId($command->agentId)->resolve();

        $authorization = $this->profiles->profileAuthorizationOf($agent->asResource());

        $agent->setDispatch($command->setting, $command->isEnabled, $authorization);
    }
}
