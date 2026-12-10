<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

/**
 * A profile's new starts run this revision from now on.
 *
 * @deprecated
 */
final readonly class ProfileRevisionUsed implements ProfileEvent
{
    public function __construct(public string $profileId, public string $revisionId) {}
}
