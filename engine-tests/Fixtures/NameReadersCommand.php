<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;

/**
 * Hands back the ids of the actors it names.
 */
final readonly class NameReadersCommand extends Command
{
    /**
     * @param  list<string>  $readerIds
     */
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Actor::class)]
        public array $readerIds,
    ) {}
}
