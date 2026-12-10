<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Contracts;

use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\States\Contracts\Events\Event;

/**
 * A Profiles row fact the owner's Accounts page shows: the driver it belongs to and the account, attempt or notice
 * the page refreshes for.
 *
 * @deprecated
 */
interface AccountsPageFact extends Event
{
    /**
     * The driver whose accounts page shows the fact.
     */
    public DriverKey $driver { get; }

    /**
     * The id of the account or sign-in the fact is about.
     */
    public function subjectId(): string;
}
