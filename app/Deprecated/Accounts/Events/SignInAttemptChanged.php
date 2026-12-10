<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Events;

use App\Deprecated\Accounts\Contracts\AccountsPageFact;
use App\Deprecated\Accounts\Enums\SignInStatus;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Accounts\Events\AccountEvent;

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
