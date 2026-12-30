<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\KeepGivenText;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;

/**
 * Notes that an actor was given a text that need not be given again while the actor holds it.
 *
 * @extends Command<null>
 */
#[ChangesOwnRows]
final readonly class KeepGivenTextCommand extends Command
{
    /**
     * @param  string  $actorId
     * @param  string  $key  names what was given, such as a record
     * @param  string  $mark  what tells how far or in which version it was given
     */
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
        public string $key,
        public string $mark,
    ) {}
}
