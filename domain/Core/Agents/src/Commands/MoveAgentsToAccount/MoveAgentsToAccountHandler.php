<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\MoveAgentsToAccount;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\AgentAccountAccess;
use Domain\Core\Agents\Support\AgentsWithoutAccount;
use Illuminate\Support\Collection;

#[Handles(MoveAgentsToAccountCommand::class)]
final readonly class MoveAgentsToAccountHandler extends CommandHandler
{
    public function __construct(
        private LoginFileWriter $logins,
        private AgentAccountAccess $access,
        private AgentsWithoutAccount $agents,
    ) {}

    /**
     * Moves each agent left without an account whose users may all use this one, with the sessions it resumes.
     *
     * @param  MoveAgentsToAccountCommand  $command
     * @param  Account  $account
     * @return Collection<int, Agent>
     */
    public function handle(MoveAgentsToAccountCommand $command, Account $account): Collection
    {
        $agents = $this->agents->query()
            ->mayFitAccount($account)
            ->get()
            ->filter($this->isAllowed(?, $account));

        foreach ($agents->pluck('account_id')->unique() as $previousId) {
            $this->logins->copySessions($previousId, $command->accountId);
        }

        foreach ($agents as $agent) {
            $agent->assignAccount($account);
        }

        return $agents->values();
    }

    /**
     * Whether everyone the agent works for may use the account.
     */
    private function isAllowed(Agent $agent, Account $account): bool
    {
        if ($account->is_for_everyone) {
            return true;
        }

        $userIds = $this->access->userIdsOf($agent);

        return $userIds !== [] && array_all($userIds, $account->isAllowedFor(...));
    }
}
