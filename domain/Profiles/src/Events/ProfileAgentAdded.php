<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

/**
 * An agent works by a profile from now on.
 */
final readonly class ProfileAgentAdded implements ProfileEvent
{
    public function __construct(
        public string $profileId,
        public int $number,
        public string $actorId,
    ) {}
}
