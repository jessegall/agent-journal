<?php

declare(strict_types=1);

namespace App\Accounts\Events;

use App\Accounts\Contracts\ShownOnAccounts;

/**
 * The owner renamed an account.
 */
final readonly class AccountRenamed implements AccountEvent, ShownOnAccounts
{
    public function __construct(public string $accountId, public string $driver) {}

    public function subjectId(): string
    {
        return $this->accountId;
    }
}
