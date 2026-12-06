<?php

declare(strict_types=1);

namespace App\Accounts\Events;

use App\Accounts\Contracts\AccountsPageFact;
use App\Bus\Results\DefersUntilCommit;
use App\Drivers\DriverKey;

/**
 * The owner renamed an account.
 */
final readonly class AccountRenamed implements AccountEvent, AccountsPageFact
{
    use DefersUntilCommit;

    public function __construct(public string $accountId, public DriverKey $driver) {}

    public function subjectId(): string
    {
        return $this->accountId;
    }
}
