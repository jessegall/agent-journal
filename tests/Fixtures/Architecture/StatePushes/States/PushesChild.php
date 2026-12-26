<?php

declare(strict_types=1);

namespace Tests\Fixtures\Architecture\StatePushes\States;

use App\Engine\States\ActorState;
use App\Engine\States\Contracts\StateBuilder;

/**
 * A class beside the states that builds the one it hands over.
 */
final readonly class PushesChild
{
    public function __construct(private StateBuilder $states) {}

    /**
     * @param  class-string<ActorState>  $state
     */
    public function child(string $state, string $actorId): ActorState
    {
        return $this->states->build($state, [], $actorId);
    }
}
