<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\StateAttributes;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\State;

#[State(Actor::class, 'shelves.root', isRoot: true)]
final class ShelfRootState extends ActorState
{
}
