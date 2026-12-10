<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;

/**
 * Hands back the keys of the actors it names.
 */
final readonly class NameReadersCommand extends Command
{
    /**
     * @param  list<string>  $readerKeys
     */
    public function __construct(
        #[AuthenticatedActor]
        public string $actorKey,
        #[Target(Actor::class)]
        public array $readerKeys,
    ) {}
}
