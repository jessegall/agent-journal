<?php

declare(strict_types=1);

namespace Domain\Notes\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Notes\Models\Note;

/**
 * Shows the card of a new note in the chat its writer works in.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ShowNewNote implements Job
{
    public function __construct(public string $noteId) {}

    /**
     * Writes the place of the card; nothing for a note a user made, or for work no user sees.
     */
    public function handle(ChatApi $chat, CurrentInbox $currentInbox): void
    {
        foreach ($currentInbox->shownId() as $inboxId) {
            $chat->showRecord($inboxId, RecordReference::to(Note::class, $this->noteId));
        }
    }
}
