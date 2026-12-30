<?php

declare(strict_types=1);

namespace Domain\Automation\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\RecordReference;
use Domain\Automation\Commands\DeleteDraftsInPlace\DeleteDraftsInPlaceCommand;
use Domain\Automation\Models\AutomationDraft;
use Domain\Core\Inboxes\Events\InboxDeleted;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Deletes the drafts of a chat that is gone, as nobody can open them any more.
 */
final readonly class DeleteDraftsOfInbox
{
    public function __construct(private CommandBus $bus) {}

    /**
     * Deletes the drafts that stood in the chat together.
     */
    public function handle(InboxDeleted $event): void
    {
        $home = RecordReference::to(Inbox::class, $event->inboxId);

        if (AutomationDraft::query()->in($home)->exists()) {
            $this->bus->dispatch(new DeleteDraftsInPlaceCommand($home->toText()));
        }
    }
}
