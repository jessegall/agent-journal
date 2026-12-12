<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\State;

/**
 * A test state that pushes a note and then a validation as it enters.
 */
#[State(Actor::class, 'boxes.packing')]
final class BoxPackingState extends ActorState
{
    // ----------[ Lifecycle ]----------

    /**
     * @return iterable<ActorState>
     */
    public function onEnter(): iterable
    {
        yield new BoxNoteState();
        yield new BoxValidationState();
    }
}
