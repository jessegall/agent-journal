<?php

declare(strict_types=1);

namespace Tests\Fixtures\EngineQueries\src;

use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Shell\Contracts\ProcessReader;

/**
 * A class of a domain that reads the accounts by itself, and the processes through their front door.
 */
final readonly class AccountNames
{
    public function __construct(private ProcessReader $processes) {}

    /**
     * @return list<string>
     */
    public function all(): array
    {
        return Account::query()->pluck('label')->all();
    }

    /**
     * Whether the account and the process of the ids are there.
     */
    public function hasBoth(string $accountId, string $processId): bool
    {
        return Account::findById($accountId)->isDefined() && $this->processes->commandOf($processId)->isDefined();
    }
}
