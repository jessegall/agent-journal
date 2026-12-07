<?php

declare(strict_types=1);

namespace App\Accounts\Routines;

use App\Drivers\Dtos\SignInChallenge;

final readonly class SignInObservation
{
    public function __construct(
        public string $containerId,
        public string $digest,
        public SignInChallenge|null $challenge = null,
        public int|null $exitCode = null,
    ) {}
}
