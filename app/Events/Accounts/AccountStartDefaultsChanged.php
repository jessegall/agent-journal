<?php

declare(strict_types=1);

namespace App\Events\Accounts;

/**
 * An account's start defaults changed: its model, its effort, or whether it is its driver's default.
 */
final readonly class AccountStartDefaultsChanged implements AccountEvent
{
    public function __construct(public string $accountId, public string $driver) {}
}
