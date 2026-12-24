<?php

declare(strict_types=1);

namespace Domain\Automation\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\RecordReference;
use Domain\Automation\Commands\DeleteAutomationDraft\DeleteAutomationDraftCommand;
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
     * Deletes each draft that stood in the chat.
     */
    public function handle(InboxDeleted $event): void
    {
        $home = RecordReference::to(Inbox::class, $event->inboxId);

        foreach (AutomationDraft::query()->in($home)->lazyById(100) as $draft) {
            $this->bus->dispatch(new DeleteAutomationDraftCommand($draft->id));
        }
    }
}
