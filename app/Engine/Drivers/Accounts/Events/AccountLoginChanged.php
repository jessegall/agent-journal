<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Events;

/**
 * A provider login moved on: it shows its challenge, connected its account, or failed.
 */
final readonly class AccountLoginChanged implements AccountLoginEvent
{
    public function __construct(
        public string $loginId,
        public string $actorId,
    ) {}
}
