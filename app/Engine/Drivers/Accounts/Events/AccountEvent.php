<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An event of an account agents run on, naming the account and its provider's key.
 */
interface AccountEvent extends BusMessage
{
    public string $accountId { get; }

    public string $provider { get; }
}
