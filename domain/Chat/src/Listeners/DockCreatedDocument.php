<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\Commands\DockRecord\DockRecordCommand;
use Domain\Chat\Docking\DockableDocument;
use Domain\Core\Agents\CurrentInbox;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Events\DocumentCreated;

/**
 * Docks a new document in the chat the agent that wrote it works in.
 */
#[RequiresOptionalDomain(DocumentsDomain::class)]
final readonly class DockCreatedDocument
{
    public function __construct(private CommandBus $commands, private CurrentInbox $currentInbox) {}

    /**
     * Offers the document to the dock of the agent's chat; nothing for a writer that works in no chat.
     */
    public function handle(DocumentCreated $created): void
    {
        $dockable = new DockableDocument($created->documentId);

        foreach ($this->currentInbox->id() as $inboxId) {
            $this->commands->dispatch(new DockRecordCommand($inboxId, $dockable));
        }
    }
}
