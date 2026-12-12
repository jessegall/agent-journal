<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\ListenEvent;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Contracts\BusMessage;

/**
 * Walks the actor's stack for one event its states handle.
 */
final readonly class ListenEventCommand extends Command implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        public BusMessage $event,
    ) {}
}
