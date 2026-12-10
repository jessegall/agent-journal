<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;

/**
 * Puts a book on a shelf.
 */
final readonly class ShelveBookCommand extends Command
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorKey,
        #[Target(Shelf::class)]
        public string $shelfId,
        public string $title,
    ) {}
}
