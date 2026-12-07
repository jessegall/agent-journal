<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A profile was retired.
 */
final readonly class ProfileRetired implements ProfileEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $profileId,
    ) {}
}
