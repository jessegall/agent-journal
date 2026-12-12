<?php

declare(strict_types=1);

namespace App\Engine\Presence\Commands\UpdateActorPresence;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;

/**
 * Records that the acting actor gave a sign now, bringing it online.
 */
final readonly class UpdateActorPresenceCommand extends Command
{
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
    ) {}
}
