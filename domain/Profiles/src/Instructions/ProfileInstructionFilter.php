<?php

declare(strict_types=1);

namespace Domain\Profiles\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Contracts\InstructionFilter;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Support\AgentProfileReader;
use Override;

/**
 * Leaves out the pieces the agent's profile switched off.
 */
final readonly class ProfileInstructionFilter implements InstructionFilter
{
    public function __construct(private AgentProfileReader $profiles) {}

    #[Override]
    public function refusedKeys(Actor $actor): array
    {
        return $this->profiles->profileOf($actor->actorId())
            ->map(static fn (Profile $profile): array => $profile->excluded_instructions)
            ->getOrElse([]);
    }
}
