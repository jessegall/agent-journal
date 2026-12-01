<?php

declare(strict_types=1);

namespace App\Events\Accounts;

use App\Accounts\Enums\SignInStatus;

/**
 * A sign-in moved on: it started, showed its challenge, is checking, or ended as it says.
 */
final readonly class SignInAttemptChanged implements AccountEvent
{
    public function __construct(
        public string $attemptId,
        public string $driver,
        public SignInStatus $status,
    ) {}
}
