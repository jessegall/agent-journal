<?php

declare(strict_types=1);

namespace App\Events\Accounts;

use App\Accounts\Contracts\ShownOnAccounts;
use App\Accounts\Contracts\SignInAttemptEvent;

/**
 * A sign-in attempt waits for the user to answer its challenge, so the open Accounts page shows where to answer it.
 */
final readonly class SignInAttemptHandedToUser implements AccountEvent, ShownOnAccounts, SignInAttemptEvent
{
    public function __construct(public string $driver, public string $attemptId, public string|null $accountId) {}

    public function driver(): string
    {
        return $this->driver;
    }

    /**
     * The account the attempt signs in again, or the attempt itself while it adds a new account.
     */
    public function subjectId(): string
    {
        return $this->accountId ?? $this->attemptId;
    }
}
