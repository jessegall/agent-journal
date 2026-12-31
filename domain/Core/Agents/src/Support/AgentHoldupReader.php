<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Accounts\AccountFilters;
use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Core\Agents\Contracts\WorkWaitSource;
use Domain\Core\Agents\States\WaitingState;

/**
 * Reads what keeps agents from going on by themselves: a wait for a process or an answer, or a used up account.
 */
final readonly class AgentHoldupReader
{
    public function __construct(
        private KnownFrameReader $frames,
        private AccountsApi $accounts,
        private Journal $journal,
    ) {}

    /**
     * Those of the actors that wait for a process or an answer.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    public function waitingAmong(array $actorIds): array
    {
        if ($actorIds === []) {
            return [];
        }

        $waiting = $this->frames->holdersOf(WaitingState::class, $actorIds);

        foreach ($this->journal->extensions()->implementing(WorkWaitSource::class)->make() as $source) {
            array_push($waiting, ...$source->waitingActorIds($actorIds));
        }

        return $waiting;
    }

    /**
     * Those of the accounts of which a limit is used up and has not started again.
     *
     * @param  list<string>  $accountIds
     * @return list<string>
     */
    public function usedUpAccountsAmong(array $accountIds): array
    {
        if ($accountIds === []) {
            return [];
        }

        return $this->accounts->findMany(AccountFilters::all()->only($accountIds))
            ->filter(self::hasNoUsage(...))
            ->keys()
            ->values()
            ->all();
    }

    /**
     * Whether a limit of the account is used up and has not started again.
     */
    private static function hasNoUsage(AccountContract $account): bool
    {
        return array_any($account->usageLimits, static fn (UsageLimitData $limit): bool => $limit->stillBlocks());
    }
}
