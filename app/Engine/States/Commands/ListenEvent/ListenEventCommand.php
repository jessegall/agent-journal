<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\ListenEvent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\BusMessage;

/**
 * Walks the actor's stack for one event its states handle.
 *
 * @extends Command<null>
 */
#[ChangesOwnRows]
final readonly class ListenEventCommand extends Command
{
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
        public BusMessage $event,
        public bool $restoresRoots = false,
    ) {}
}
