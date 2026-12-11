<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\CreateAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use PhpOption\Option;

/**
 * Makes an existing actor an agent, with a name and the next agent number.
 */
final readonly class CreateAgentCommand extends AgentCommand
{
    /**
     * @param  Option<string>  $projectId  the project the agent works in; none for an agent without one
     */
    public function __construct(
        #[Target(Actor::class)]
        public string $participantId,
        #[Target(Account::class)]
        public string $accountId,
        public CreateAgentData $data,
        public Option $projectId,
    ) {}
}
