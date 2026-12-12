<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\StateAttributes;

use App\Engine\States\ActorState;
use App\Engine\States\Attributes\State;
use App\Engine\Actors\Contracts\Actor;

#[State(Actor::class, 'shelves.note')]
final class ShelfNoteState extends ActorState
{
}
