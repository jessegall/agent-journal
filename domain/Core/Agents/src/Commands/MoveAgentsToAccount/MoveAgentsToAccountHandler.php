<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\MoveAgentsToAccount;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Support\Collection;

#[Handles(MoveAgentsToAccountCommand::class)]
final readonly class MoveAgentsToAccountHandler extends CommandHandler
{
    public function __construct(private LoginFileWriter $logins) {}

    /**
     * Moves each agent left without an account, with the sessions it resumes.
     *
     * @param  MoveAgentsToAccountCommand  $command
     * @param  Account  $account
     * @return Collection<int, Agent>
     */
    public function handle(MoveAgentsToAccountCommand $command, Account $account): Collection
    {
        $accountIds = Account::query()->pluck('id')->values()->all();

        $agents = Agent::query()
            ->outsideAccounts($accountIds)
            ->get()
            ->filter(static fn (Agent $agent): bool => $agent->runsOn($account));

        foreach ($agents->pluck('account_id')->unique() as $previousId) {
            $this->logins->copySessions($previousId, $command->accountId);
        }

        foreach ($agents as $agent) {
            $agent->assignAccount($account);
        }

        return $agents->values();
    }
}
