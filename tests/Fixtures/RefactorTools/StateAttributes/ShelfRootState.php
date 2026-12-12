<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\StateAttributes;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\RootState;
use App\Engine\States\Attributes\StateType;

#[RootState(Actor::class)]
#[StateType('shelves.root')]
final class ShelfRootState extends ActorState
{
}
