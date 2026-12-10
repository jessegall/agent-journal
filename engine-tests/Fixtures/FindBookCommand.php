<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;

/**
 * Reads a book through its shelf.
 */
final readonly class FindBookCommand extends Command
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorKey,
        #[Target(Shelf::class)]
        public string $shelfId,
        #[Child(Book::class)]
        public string $bookId,
    ) {}
}
