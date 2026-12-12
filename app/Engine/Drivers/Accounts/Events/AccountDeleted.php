<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Events;

/**
 * An account was deleted.
 */
final readonly class AccountDeleted implements AccountEvent
{
    public function __construct(public string $accountId, public string $provider) {}
}
