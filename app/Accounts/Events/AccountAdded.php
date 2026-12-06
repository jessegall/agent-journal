<?php

declare(strict_types=1);

namespace App\Accounts\Events;

use App\Accounts\Contracts\ShownOnAccounts;
use App\Bus\Results\DefersUntilCommit;
use App\Drivers\DriverKey;

/**
 * The owner added an account.
 */
final readonly class AccountAdded implements AccountEvent, ShownOnAccounts
{
    use DefersUntilCommit;

    public function __construct(public string $accountId, public DriverKey $driver) {}

    public function subjectId(): string
    {
        return $this->accountId;
    }
}
