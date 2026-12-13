<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;

/**
 * An event of an account agents run on, naming the account and its provider.
 */
interface AccountEvent extends BusMessage
{
    public string $accountId { get; }

    public AccountProvider $provider { get; }
}
