<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\CommandIdReads;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;

/**
 * Sends a note to a shelf, by the actor that writes it.
 */
final readonly class SendNoteCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        #[Target(Shelf::class)]
        public string $shelfId,
        public string $text,
    ) {}
}
