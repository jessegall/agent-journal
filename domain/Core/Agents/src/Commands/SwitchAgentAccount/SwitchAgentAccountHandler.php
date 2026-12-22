<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\SwitchAgentAccount;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Core\Agents\Data\SwitchAgentAccountData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\AgentAccountAccess;

#[Handles(SwitchAgentAccountCommand::class)]
final readonly class SwitchAgentAccountHandler extends CommandHandler
{
    public function __construct(private AgentAccountAccess $access) {}

    /**
     * Puts the agent on the account, with a model and an effort its driver has.
     */
    public function handle(
        SwitchAgentAccountCommand $command,
        Agent $agent,
        Account $account,
        SwitchAgentAccountData $data,
    ): Agent {
        if ($agent->account_id !== $command->accountId) {
            $this->access->assertMayStart($account);
        }

        $agent->switchTo($account, $data);

        return $agent;
    }
}
