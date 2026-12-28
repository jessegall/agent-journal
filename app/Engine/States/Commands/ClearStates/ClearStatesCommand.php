<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\ClearStates;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;

/**
 * Clears the stack of an actor that is over. An event for the actor gives it the roots of its type back.
 *
 * @extends Command<null>
 */
#[ChangesOwnRows]
final readonly class ClearStatesCommand extends Command
{
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
    ) {}
}
