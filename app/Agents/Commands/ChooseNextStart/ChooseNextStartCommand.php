<?php

declare(strict_types=1);

namespace App\Agents\Commands\ChooseNextStart;

use App\Agents\Dtos\ChosenAccount;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Drivers\DriverKey;
use App\Profiles\Policies\ProfilePolicy;

/**
 * The owner switches the driver of an agent that runs no session: nothing starts now, and the agent's next message
 * starts it on this driver, model and account.
 *
 * @extends Command<null>
 */
#[Authorize(ProfilePolicy::class, AccessType::ConfigureAgentStart)]
final readonly class ChooseNextStartCommand extends Command
{
    public function __construct(
        public string $agentId,
        public DriverKey $driver,
        public string $model,
        public ChosenAccount $account,
    ) {}
}
