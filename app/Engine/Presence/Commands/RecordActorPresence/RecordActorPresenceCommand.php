<?php

declare(strict_types=1);

namespace App\Engine\Presence\Commands\RecordActorPresence;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;

/**
 * Records that the acting actor gave a sign now, bringing it online.
 *
 * @extends Command<null>
 */
#[ChangesOwnRows]
final readonly class RecordActorPresenceCommand extends Command
{
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
    ) {}
}
