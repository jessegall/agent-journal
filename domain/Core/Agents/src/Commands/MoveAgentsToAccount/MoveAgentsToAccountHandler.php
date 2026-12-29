<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\MoveAgentsToAccount;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\StagesData;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\AgentAccountAccess;
use Domain\Core\Agents\Support\AgentsWithoutAccount;
use Domain\Core\Agents\Support\StagedSessionCopies;
use Illuminate\Support\Collection;
use Override;

/**
 * @implements StagesData<MoveAgentsToAccountCommand>
 */
#[Handles(MoveAgentsToAccountCommand::class)]
final readonly class MoveAgentsToAccountHandler extends CommandHandler implements StagesData
{
    public function __construct(
        private LoginFileWriter $logins,
        private AgentAccountAccess $access,
        private AgentsWithoutAccount $agents,
    ) {}

    /**
     * The sessions the agents resume, copied to the account before the transaction.
     *
     * @param  MoveAgentsToAccountCommand  $command
     * @return StagedSessionCopies
     */
    #[Override]
    public function stagedFor(Command $command): StagedSessionCopies
    {
        $accountId = $command->accountId;

        return new StagedSessionCopies($this->logins, fn (): array => $this->previousIdsFor($accountId), $accountId);
    }

    /**
     * Moves each agent left without an account whose users may all use this one, with the sessions it resumes.
     *
     * @param  Account  $account
     * @param  StagedSessionCopies  $copies
     * @return Collection<int, Agent>
     */
    public function handle(Account $account, StagedSessionCopies $copies): Collection
    {
        $agents = $this->movableTo($account)
            ->filter(static fn (Agent $agent): bool => $copies->hasCopied($agent->account_id));

        foreach ($agents as $agent) {
            $agent->assignAccount($account);
        }

        return $agents->values();
    }

    /**
     * The accounts the agents that move to the account run on now.
     *
     * @param  string  $accountId
     * @return list<string>
     */
    private function previousIdsFor(string $accountId): array
    {
        foreach (Account::findById($accountId) as $account) {
            return $this->movableTo($account)->pluck('account_id')->unique()->values()->all();
        }

        return [];
    }

    /**
     * The agents left without an account that may run on this one.
     *
     * @param  Account  $account
     * @return Collection<int, Agent>
     */
    private function movableTo(Account $account): Collection
    {
        return $this->agents->query()->mayFitAccount($account)->get()->filter($this->isAllowed(?, $account))->toBase();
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
