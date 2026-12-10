<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Dtos\Support;

use App\Agents\Models\AgentSession;
use Illuminate\Support\Collection;

/**
 * The sessions an account list shows of its accounts: the running ones and the recent ones.
 *
 * @deprecated
 */
final readonly class AccountSessionUsage
{
    /**
     * @param  Collection<int, AgentSession>  $running
     * @param  Collection<int, AgentSession>  $recent
     */
    public function __construct(
        private Collection $running,
        private Collection $recent,
    ) {}

    /**
     * How many sessions of the account are running.
     */
    public function runningCountOf(string $accountId): int
    {
        return $this->running->where('account_id', $accountId)->count();
    }

    /**
     * The account's recent sessions, newest first.
     *
     * @return list<AgentSession>
     */
    public function recentOf(string $accountId): array
    {
        return array_values($this->recent->where('account_id', $accountId)->all());
    }
}
