<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Events;

use App\Deprecated\Accounts\Contracts\AccountsPageFact;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Accounts\Events\AccountEvent;

/**
 * An account was signed in again; its login file was written anew.
 *
 * @deprecated
 */
final readonly class AccountSignedIn implements AccountEvent, AccountsPageFact
{
    public function __construct(public string $accountId, public DriverKey $driver) {}

    public function subjectId(): string
    {
        return $this->accountId;
    }
}
