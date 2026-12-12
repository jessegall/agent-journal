<?php

declare(strict_types=1);

namespace App\Engine\Presence\Commands\UpdateActorPresence;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\AuthenticatedCommand;

/**
 * Records that the acting actor gave a sign now, bringing it online.
 */
final readonly class UpdateActorPresenceCommand extends Command implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
    ) {}
}
