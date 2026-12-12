<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\FadeMemories;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Memory\Commands\MemoryCommand;

/**
 * Takes one weight from every active memory of the actor, and fades the ones already at weight 0.
 */
final readonly class FadeMemoriesCommand extends MemoryCommand implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
    ) {}
}
