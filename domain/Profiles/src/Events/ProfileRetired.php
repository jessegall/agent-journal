<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

/**
 * A profile was retired.
 */
final readonly class ProfileRetired implements ProfileEvent
{
    public function __construct(
        public string $profileId,
    ) {}
}
