<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\StartNotesChat;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Chat\Data\StartedChatData;
use Domain\TestExtension\Data\StartNotesChatData;

/**
 * Starts a chat about the notes with a new agent, which works in the project.
 *
 * @extends Command<StartedChatData>
 */
#[Atomic]
#[PageCommand(PageAccess::Everyone, PageOutcome::NewRecord)]
final readonly class StartNotesChatCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public StartNotesChatData $data) {}
}
