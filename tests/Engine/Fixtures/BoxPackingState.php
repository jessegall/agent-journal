<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\State;
use Generator;
use Override;

/**
 * A test state that pushes a note and then a validation as it enters.
 */
#[State(Actor::class, 'boxes.packing')]
final class BoxPackingState extends ActorState
{
    /**
     * The label of the box that starts the packing.
     */
    public const string LABEL = 'Packing';

    /**
     * @return Generator<mixed, ActorState>
     */
    #[Override]
    public function onEnter(): Generator
    {
        yield new BoxNoteState();
        yield new BoxValidationState();
    }
}
