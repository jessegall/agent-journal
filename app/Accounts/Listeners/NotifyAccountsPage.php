<?php

declare(strict_types=1);

namespace App\Accounts\Listeners;

use App\Accounts\Contracts\AccountsPageFact;
use App\Accounts\Events\AccountsChanged;
use App\Bus\Contracts\Events\Listener;

/**
 * Notifies the owner's Accounts page to reread when a committed Profiles fact it shows arrives, naming the driver and
 * the account, attempt or notice the fact is about.
 *
 * @deprecated
 */
final readonly class NotifyAccountsPage implements Listener
{
    public function handle(AccountsPageFact $fact): AccountsChanged
    {
        return new AccountsChanged($fact->driver, $fact->subjectId());
    }
}
