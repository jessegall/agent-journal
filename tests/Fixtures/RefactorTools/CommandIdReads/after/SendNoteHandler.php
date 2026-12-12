<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\CommandIdReads;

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
    public function handle(SendNoteCommand $command): string
    {
        $shelfId = $command->shelfId;

        return $this->noteOf($command->authenticatedActorId, $command->text).$shelfId;
    }

    /**
     * The note as the actor wrote it.
     */
    private function noteOf(string $authenticatedActorId, string $text): string
    {
        return $authenticatedActorId . ': '.$text;
    }
}
