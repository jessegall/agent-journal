<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

use App\Engine\Publishing\Contracts\OneAgentChange;

/**
 * An agent works by a profile from now on.
 */
final readonly class ProfileAgentAdded implements OneAgentChange, ProfileEvent
{
    public function __construct(
        public string $profileId,
        public int $number,
        public string $actorId,
    ) {}
}
