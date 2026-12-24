<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\SwitchAgentAccount;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Data\SwitchAgentAccountData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;

/**
 * Lets an agent go on with another account and its driver, from its next turn on.
 *
 * @extends AgentCommand<AgentResource>
 */
#[PageCommand]
#[Policy(Agent::class, Authorize::Update)]
final readonly class SwitchAgentAccountCommand extends AgentCommand
{
    public function __construct(
        #[Target(Agent::class)]
        public string $agentId,
        #[Target(Account::class)]
        public string $accountId,
        public SwitchAgentAccountData $data,
    ) {}
}
