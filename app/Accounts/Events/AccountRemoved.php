<?php

declare(strict_types=1);

namespace App\Accounts\Events;

use App\Accounts\Contracts\ShownOnAccounts;
use App\Bus\Results\DefersUntilCommit;

/**
 * The owner removed an account, and its login with it.
 */
final readonly class AccountRemoved implements AccountEvent, ShownOnAccounts
{
    use DefersUntilCommit;

    public function __construct(public string $accountId, public string $driver) {}

    public function subjectId(): string
    {
        return $this->accountId;
    }
}
