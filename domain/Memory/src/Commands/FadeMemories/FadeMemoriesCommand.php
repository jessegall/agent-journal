<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\FadeMemories;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use Domain\Memory\Commands\MemoryCommand;

/**
 * Takes one weight from every active memory of the actor, and fades the ones already at weight 0.
 *
 * @extends MemoryCommand<void>
 */
final readonly class FadeMemoriesCommand extends MemoryCommand
{
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
    ) {}
}
