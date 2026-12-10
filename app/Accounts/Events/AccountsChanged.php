<?php

declare(strict_types=1);

namespace App\Accounts\Events;

use App\Accounts\Concerns\ChangesAccountChoices;
use App\Drivers\DriverKey;
use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;

/**
 * A saved account of a driver changed what its owner sees: chosen, renamed, signed in or removed. It names the
 * driver and the account by id alone, once the change has committed.
 *
 * @deprecated
 */
final readonly class AccountsChanged implements AccountEvent, ClientUpdate, ListSubjectFact
{
    use ChangesAccountChoices;

    public function __construct(
        public DriverKey $driver,
        public string $accountId,
    ) {}
}
