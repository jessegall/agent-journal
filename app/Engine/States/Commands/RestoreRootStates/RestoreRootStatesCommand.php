<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\RestoreRootStates;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;

/**
 * Gives an actor whose stack was cleared the roots of its type back.
 *
 * @extends Command<null>
 */
#[ChangesOwnRows]
final readonly class RestoreRootStatesCommand extends Command
{
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
    ) {}
}
