<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Options\Option;
use App\Engine\States\Contracts\CurrentWalk;
use Domain\Profiles\Models\Profile;

/**
 * Reads the profile an agent is on, once for all states of one walk.
 */
final readonly class AgentProfileReader
{
    public function __construct(private CurrentWalk $walk) {}

    /**
     * The profile of the agent; none for an agent on no profile.
     *
     * @param  string  $actorId
     * @return Option<Profile>
     */
    public function profileOf(string $actorId): Option
    {
        return $this->walk->remember(
            "profile:{$actorId}",
            static fn (): Option => Profile::query()->forAgent($actorId)->option(),
        );
    }
}
