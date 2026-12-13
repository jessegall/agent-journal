<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\OfferDockItem\OfferDockItemCommand;
use Domain\Chat\Data\OfferDockItemData;
use Domain\Core\Agents\CurrentInbox;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Events\DocumentCreated;
use Domain\Documents\Models\Document;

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
        $record = RecordReference::to(Document::class, $created->documentId)->toText();
        $data = OfferDockItemData::from(['record' => $record]);

        foreach ($this->currentInbox->id() as $inboxId) {
            $this->commands->dispatch(new OfferDockItemCommand($inboxId, $data));
        }
    }
}
