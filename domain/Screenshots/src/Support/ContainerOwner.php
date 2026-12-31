<?php

declare(strict_types=1);

namespace Domain\Screenshots\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Dto\RunOrigin;

/**
 * Whose container an agent works in: its own, or that of the agent whose run it works in.
 */
final readonly class ContainerOwner
{
    public function __construct(private CurrentRun $run) {}

    /**
     * The id of the actor the container is labelled with.
     */
    public function idOf(Actor $actor): string
    {
        return $this->run->origin()
            ->map(static fn (RunOrigin $origin): string => $origin->actorId)
            ->getOrElse($actor->actorId());
    }
}
