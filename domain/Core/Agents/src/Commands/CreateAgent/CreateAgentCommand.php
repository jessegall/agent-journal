<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\CreateAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Resources\AgentResource;

/**
 * Makes an existing actor an agent, with a name and the next agent number.
 *
 * @extends AgentCommand<AgentResource>
 */
#[Atomic]
final readonly class CreateAgentCommand extends AgentCommand
{
    public function __construct(
        #[Target(Actor::class)]
        public string $participantId,
        #[Target(Account::class)]
        public string $accountId,
        public CreateAgentData $data,
    ) {}
}
