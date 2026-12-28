<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\RenewToolCard;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;

/**
 * Writes the rules of the actor's stack down anew, so its next tool is answered from them.
 *
 * @extends Command<null>
 */
#[ChangesOwnRows]
final readonly class RenewToolCardCommand extends Command
{
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
    ) {}
}
