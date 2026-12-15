<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Events;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;

/**
 * An account got a new name.
 */
final readonly class AccountUpdated implements AccountEvent
{
    public function __construct(public string $accountId, public AccountProvider $provider) {}
}
