<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\SwitchAgentAccount;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Core\Agents\Data\SwitchAgentAccountData;
use Domain\Core\Agents\Models\Agent;

#[Handles(SwitchAgentAccountCommand::class)]
final readonly class SwitchAgentAccountHandler extends CommandHandler
{
    /**
     * Puts the agent on the account, with a model and an effort its program has.
     */
    public function handle(Agent $agent, Account $account, SwitchAgentAccountData $data): Agent
    {
        $model = $account->provider->modelOf($data->model);
        $effort = $account->provider->effortOf($data->effort);

        $agent->switchTo($account, $model, $effort);

        return $agent;
    }
}
