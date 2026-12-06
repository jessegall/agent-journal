<?php

declare(strict_types=1);

namespace App\Accounts\Events;

use App\Accounts\Contracts\AccountsPageFact;
use App\Bus\Results\DefersUntilCommit;
use App\Drivers\DriverKey;

/**
 * An account was signed in again; its login file was written anew.
 */
final readonly class AccountSignedIn implements AccountEvent, AccountsPageFact
{
    use DefersUntilCommit;

    public function __construct(public string $accountId, public DriverKey $driver) {}

    public function subjectId(): string
    {
        return $this->accountId;
    }
}
