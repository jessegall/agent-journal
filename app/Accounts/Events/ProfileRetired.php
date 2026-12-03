<?php

declare(strict_types=1);

namespace App\Accounts\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A profile was retired.
 */
final readonly class ProfileRetired implements AccountEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $profileId,
    ) {}
}
