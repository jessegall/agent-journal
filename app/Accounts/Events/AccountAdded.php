<?php

declare(strict_types=1);

namespace App\Accounts\Events;

use App\Accounts\Contracts\AccountsPageFact;
use App\Drivers\DriverKey;

/**
 * The owner added an account.
 *
 * @deprecated
 */
final readonly class AccountAdded implements AccountEvent, AccountsPageFact
{
    public function __construct(public string $accountId, public DriverKey $driver) {}

    public function subjectId(): string
    {
        return $this->accountId;
    }
}
