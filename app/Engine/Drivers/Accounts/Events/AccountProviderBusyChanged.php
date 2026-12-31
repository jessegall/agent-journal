<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Events;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;

/**
 * The provider of an account began to keep a turn waiting, or answered again.
 */
final readonly class AccountProviderBusyChanged implements AccountEvent
{
    public function __construct(
        public string $accountId,
        public AccountProvider $provider,
    ) {}
}
