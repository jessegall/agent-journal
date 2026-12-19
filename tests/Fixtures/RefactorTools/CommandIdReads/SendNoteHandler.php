<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\CommandIdReads;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;

/**
 * Sends the note, reading ids from the records the bus bound instead of from the command.
 */
#[Handles(SendNoteCommand::class)]
final readonly class SendNoteHandler
{
    /**
     * The note that was sent.
     */
    public function handle(Actor $actor, Shelf $shelf, SendNoteCommand $command): string
    {
        $shelfId = $shelf->id;

        return $this->noteOf($actor, $command->text).$shelfId;
    }

    /**
     * The note as the actor wrote it.
     */
    private function noteOf(Actor $writer, string $text): string
    {
        return $writer->actorId().': '.$text;
    }
}
