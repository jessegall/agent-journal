<?php

declare(strict_types=1);

namespace App\Accounts\Events;

use App\Accounts\Contracts\ShownOnAccounts;
use App\Accounts\Enums\SignInStatus;

/**
 * A sign-in moved on: it started, showed its challenge, is checking, or ended as it says.
 */
final readonly class SignInAttemptChanged implements AccountEvent, ShownOnAccounts
{
    public function __construct(
        public string $attemptId,
        public string $driver,
        public SignInStatus $status,
    ) {}

    public function subjectId(): string
    {
        return $this->attemptId;
    }
}
