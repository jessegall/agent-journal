<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\ShowProcessEnd;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;

/**
 * Notes that an actor was shown the end of a process in the answer of a tool.
 *
 * @extends Command<null>
 */
final readonly class ShowProcessEndCommand extends Command
{
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
        public string $processId,
    ) {}
}
