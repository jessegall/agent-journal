<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A profile's new starts run this revision from now on.
 */
final readonly class ProfileRevisionUsed implements ProfileEvent
{
    use DefersUntilCommit;

    public function __construct(public string $profileId, public string $revisionId) {}
}
