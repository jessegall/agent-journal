<?php

declare(strict_types=1);

namespace App\Agents\Commands\StartAgent;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\AgentPolicy;
use App\Support\Command;

/**
 * The owner starts a new agent on a driver and one of its accounts, with the model and effort chosen; its first run
 * answers the first message it is sent. The answer is the new agent's id.
 *
 * @extends Command<string>
 */
#[Authorize(AgentPolicy::class, AccessType::Create)]
final readonly class StartAgentCommand extends Command
{
    public function __construct(
        public string $name,
        public string $driver,
        public string $accountId,
        public string $model,
        public string $effort,
    ) {}
}
