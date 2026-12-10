<?php

declare(strict_types=1);

namespace App\Accounts\Events;

use App\Accounts\Contracts\AccountsPageFact;
use App\Drivers\DriverKey;

/**
 * An account's start defaults changed: its model, its effort, or whether it is its driver's default.
 *
 * @deprecated
 */
final readonly class AccountStartDefaultsChanged implements AccountEvent, AccountsPageFact
{
    public function __construct(public string $accountId, public DriverKey $driver) {}

    public function subjectId(): string
    {
        return $this->accountId;
    }
}
