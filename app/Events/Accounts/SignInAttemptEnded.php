<?php

declare(strict_types=1);

namespace App\Events\Accounts;

use App\Accounts\Contracts\ShownOnAccounts;
use App\Accounts\Contracts\SignInAttemptEvent;
use App\Accounts\Enums\SignInStatus;

/**
 * A sign-in attempt ended in the state given, so the open Accounts page stops offering to answer it.
 */
final readonly class SignInAttemptEnded implements AccountEvent, ShownOnAccounts, SignInAttemptEvent
{
    public function __construct(
        public string $driver,
        public string $attemptId,
        public SignInStatus $status,
        public string|null $accountId,
    ) {}

    public function driver(): string
    {
        return $this->driver;
    }

    /**
     * The account the attempt signed in again, or the attempt itself while it added a new account.
     */
    public function subjectId(): string
    {
        return $this->accountId ?? $this->attemptId;
    }
}
