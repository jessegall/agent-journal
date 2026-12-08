<?php

declare(strict_types=1);

namespace Domain\Sequences\Dtos\Support;

use App\Actors\ActorReference;

/**
 * The sequence run a caller asks for: the actor that follows it and the run's id.
 */
final readonly class FollowedRunSelection
{
    public function __construct(public ActorReference $actor, public string $runId) {}
}
