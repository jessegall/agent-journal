<?php

declare(strict_types=1);

namespace App\Events\Accounts;

/**
 * The owner added an account.
 */
final readonly class AccountAdded implements AccountEvent
{
    public function __construct(public string $accountId, public string $driver) {}
}
