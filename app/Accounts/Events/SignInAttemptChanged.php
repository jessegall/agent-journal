<?php

declare(strict_types=1);

namespace App\Accounts\Events;

use App\Accounts\Contracts\AccountsPageFact;
use App\Accounts\Enums\SignInStatus;
use App\Drivers\DriverKey;

/**
 * A sign-in moved on: it started, showed its challenge, is checking, or ended as it says.
 *
 * @deprecated
 */
final readonly class SignInAttemptChanged implements AccountEvent, AccountsPageFact
{
    public function __construct(
        public string $attemptId,
        public DriverKey $driver,
        public SignInStatus $status,
    ) {}

    public function subjectId(): string
    {
        return $this->attemptId;
    }
}
