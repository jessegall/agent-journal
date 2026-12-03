<?php

declare(strict_types=1);

namespace App\Accounts\Events;

use App\Accounts\Contracts\ShownOnAccounts;

/**
 * An account's start defaults changed: its model, its effort, or whether it is its driver's default.
 */
final readonly class AccountStartDefaultsChanged implements AccountEvent, ShownOnAccounts
{
    public function __construct(public string $accountId, public string $driver) {}

    public function subjectId(): string
    {
        return $this->accountId;
    }
}
