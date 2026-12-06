<?php

declare(strict_types=1);

namespace App\Installation\Data;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/** The active account and browser session saved in the encrypted reset request. */
final class FactoryResetAccount extends Data
{
    public function __construct(
        public readonly string $userId,
        public readonly string $name,
        public readonly string $email,
        public readonly string $passwordHash,
        public readonly CarbonImmutable|null $verifiedAt,
        public readonly string $sessionId,
        public readonly string $sessionKey,
        public readonly string $csrfToken,
    ) {}
}
