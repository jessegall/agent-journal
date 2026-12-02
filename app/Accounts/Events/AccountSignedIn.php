<?php

declare(strict_types=1);

namespace App\Accounts\Events;

use App\Accounts\Contracts\ShownOnAccounts;

/**
 * An account was signed in again; its login file was written anew.
 */
final readonly class AccountSignedIn implements AccountEvent, ShownOnAccounts
{
    public function __construct(public string $accountId, public string $driver) {}

    public function subjectId(): string
    {
        return $this->accountId;
    }
}
