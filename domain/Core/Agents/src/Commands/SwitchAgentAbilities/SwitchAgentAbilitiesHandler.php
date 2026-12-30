<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\SwitchAgentAbilities;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Settings\AppEnvironment;
use Domain\Core\Agents\Data\SwitchAgentAbilitiesData;
use Domain\Core\Agents\Models\Agent;

#[Handles(SwitchAgentAbilitiesCommand::class)]
final readonly class SwitchAgentAbilitiesHandler extends CommandHandler
{
    public function __construct(private AppEnvironment $environment) {}

    /**
     * Switches what the agent may do, as the one who asks.
     */
    public function handle(Agent $agent, SwitchAgentAbilitiesData $data, Actor $actor): Agent
    {
        $agent->switchAbilities($actor, $this->environment, $data);

        return $agent;
    }
}
