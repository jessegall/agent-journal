<?php

declare(strict_types=1);

namespace App\Events\Accounts;

/**
 * The owner removed an account, and its login with it.
 */
final readonly class AccountRemoved implements AccountEvent
{
    public function __construct(public string $accountId, public string $driver) {}
}
