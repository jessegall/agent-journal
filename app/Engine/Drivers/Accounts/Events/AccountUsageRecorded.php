<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Events;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;

/**
 * A turn's tokens were added to its account's week.
 */
final readonly class AccountUsageRecorded implements AccountEvent
{
    public function __construct(public string $accountId, public AccountProvider $provider, public int $usedTokens) {}
}
