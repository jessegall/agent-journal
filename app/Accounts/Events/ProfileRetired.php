<?php

declare(strict_types=1);

namespace App\Accounts\Events;

/**
 * A profile was retired.
 */
final readonly class ProfileRetired implements AccountEvent
{
    public function __construct(
        public string $profileId,
    ) {}
}
