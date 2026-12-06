<?php

declare(strict_types=1);

namespace App\Accounts\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Drivers\DriverKey;
use App\Http\Navigation\Contracts\ClientUpdate;

/**
 * A saved account of a driver changed what its owner sees: chosen, renamed, signed in or removed. It names the
 * driver and the account by id alone, once the change has committed.
 */
final readonly class AccountsChanged implements AccountEvent, ClientUpdate
{
    use DefersUntilCommit;

    public function __construct(
        public DriverKey $driver,
        public string $accountId,
    ) {}
}
