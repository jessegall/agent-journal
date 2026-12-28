<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\PushRootStates;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;

/**
 * Puts the roots of the actor's type at the bottom of its stack, when the actor is made.
 *
 * @extends Command<null>
 */
#[ChangesOwnRows]
final readonly class PushRootStatesCommand extends Command
{
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
    ) {}
}
