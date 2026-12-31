<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\HandleHookEvents;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\TakesWaitingWork;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;

/**
 * Handles the hooks of the actor that got their response before, all that wait in one go, and returns how many there were.
 *
 * @extends Command<int>
 */
#[Atomic]
#[ChangesOwnRows]
#[InternalCommand]
#[TakesWaitingWork]
final readonly class HandleHookEventsCommand extends Command
{
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
    ) {}
}
