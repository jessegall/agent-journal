<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Events;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;

/**
 * An account was connected.
 */
final readonly class AccountCreated implements AccountEvent, AccountListEvent
{
    public function __construct(public string $accountId, public AccountProvider $provider) {}
}
