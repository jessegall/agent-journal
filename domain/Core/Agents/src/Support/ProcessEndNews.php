<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\States\Contracts\KnownFrameReader;
use App\Engine\States\GivenTextState;
use Domain\Core\Agents\States\HeldNoticesState;

/**
 * Whether the notice of the end of a process is still news for its agent.
 */
final readonly class ProcessEndNews
{
    public function __construct(private KnownFrameReader $frames) {}

    /**
     * Whether the agent was shown the end already, before the notice of it was held.
     */
    public function isShown(string $actorId, string $source): bool
    {
        return array_any(
            $this->frames->heldBy(GivenTextState::class, [$actorId]),
            static fn (GivenTextState $given): bool => $given->markOf($source)->isDefined(),
        );
    }

    /**
     * Whether the notice still waits for the agent, which it does until the agent is shown it or the end itself.
     */
    public function isHeld(string $actorId, string $source): bool
    {
        return array_any(
            $this->frames->heldBy(HeldNoticesState::class, [$actorId]),
            static fn (HeldNoticesState $held): bool => $held->holds($source),
        );
    }
}
