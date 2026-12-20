<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Events;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;

/**
 * An account's program reported its subscription and how much of its limits is used.
 */
final readonly class AccountUsageLimitsRecorded implements AccountEvent
{
    public function __construct(public string $accountId, public AccountProvider $provider) {}
}
