<?php

declare(strict_types=1);

namespace App\Accounts\Events;

use App\Accounts\Contracts\AccountsPageFact;
use App\Drivers\DriverKey;

/**
 * The owner removed an account, and its login with it.
 *
 * @deprecated
 */
final readonly class AccountRemoved implements AccountEvent, AccountsPageFact
{
    public function __construct(public string $accountId, public DriverKey $driver) {}

    public function subjectId(): string
    {
        return $this->accountId;
    }
}
