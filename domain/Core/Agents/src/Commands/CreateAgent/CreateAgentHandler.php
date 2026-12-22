<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\CreateAgent;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\Some;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\AgentAccountAccess;

#[Handles(CreateAgentCommand::class)]
final readonly class CreateAgentHandler extends CommandHandler
{
    public function __construct(private AgentAccountAccess $access, private CurrentActor $current) {}

    /**
     * Creates the agent on the account with the next number, working for whoever its maker works for.
     */
    public function handle(Account $account, CreateAgentData $data): Agent
    {
        $this->access->assertMayStart($account);

        return Agent::create($account, $data, new Some(Agent::ownerIdFor($this->current->actor())));
    }
}
