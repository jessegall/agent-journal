<?php

declare(strict_types=1);

namespace App\Events\Accounts;

/**
 * The owner renamed an account.
 */
final readonly class AccountRenamed implements AccountEvent
{
    public function __construct(public string $accountId, public string $driver) {}
}
