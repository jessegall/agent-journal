<?php

declare(strict_types=1);

namespace Domain\Toolkits\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Models\ToolkitImage;

/**
 * Reads what stands around the agent a program was allowed for, when the build of its image ends.
 */
final readonly class AgentProgramReader
{
    public function __construct(
        private ToolkitChoiceReader $choices,
        private AllowedAgentReader $allowed,
        private ActorResolver $actors,
    ) {}

    /**
     * Whether the user who allowed the program may still change the agent.
     *
     * @param  string  $agentActorId
     * @param  Option<string>  $allowedByActorId
     * @return bool
     */
    public function isStillAllowed(string $agentActorId, Option $allowedByActorId = new None()): bool
    {
        return $allowedByActorId
            ->flatMap($this->allowed->agentFor($agentActorId, ?))
            ->isDefined();
    }

    /**
     * Whether the agent starts on another image that already holds all the toolkits, such as one asked for later.
     *
     * @param  string  $agentActorId
     * @param  string  $imageId  the image the toolkits are of
     * @param  list<string>  $toolkits
     * @return bool
     */
    public function hasAll(string $agentActorId, string $imageId, array $toolkits): bool
    {
        return $this->choices->imageOfActor($agentActorId)
            ->filter(static fn (ToolkitImage $held): bool => $held->id !== $imageId && $held->isLive())
            ->map(static fn (ToolkitImage $held): bool => array_diff($toolkits, $held->live_keys) === [])
            ->getOrElse(false);
    }

    /**
     * The actor of the agent.
     */
    public function actorOf(string $agentActorId): Actor
    {
        return $this->actors->actorOf($agentActorId);
    }
}
