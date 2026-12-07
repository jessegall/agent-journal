<?php

declare(strict_types=1);

namespace App\Agents\Commands\ChooseNextSessionOptions;

use App\Agents\AgentCommand;
use App\Agents\Dtos\SelectedAccount;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Drivers\DriverKey;
use Domain\Profiles\Policies\ProfilePolicy;

/**
 * The owner switches the driver of an agent that runs no session: nothing starts now, and the agent's next message
 * starts it on this driver, model and account.
 *
 * @extends AgentCommand<null>
 */
#[Authorize(ProfilePolicy::class, AccessType::ConfigureAgentStart)]
final readonly class ChooseNextSessionOptionsCommand extends AgentCommand
{
    public function __construct(
        public string $agentId,
        public DriverKey $driver,
        public SelectedAccount $account,
        public string $model,
    ) {}
}
