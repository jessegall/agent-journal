<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Events;

use App\Deprecated\Accounts\Concerns\ChangesAccountChoices;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Http\Contracts\ListSubjectFact;
use App\Deprecated\Http\Navigation\Contracts\ClientUpdate;
use App\Deprecated\Accounts\Events\AccountEvent;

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
