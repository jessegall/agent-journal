<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\CreateAgent;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Models\Agent;

#[Handles(CreateAgentCommand::class)]
final readonly class CreateAgentHandler extends CommandHandler
{
    /**
     * Creates the agent on the account with the next number.
     */
    public function handle(Account $account, CreateAgentData $data): Agent
    {
        return Agent::create($account, $data);
    }
}
