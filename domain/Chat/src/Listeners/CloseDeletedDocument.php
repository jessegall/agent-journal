<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\CloseDockItems\CloseDockItemsCommand;
use Domain\Chat\Data\CloseDockItemsData;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Events\DocumentDeleted;
use Domain\Documents\Models\Document;

/**
 * Closes the cards of a deleted document in every chat.
 */
#[RequiresOptionalDomain(DocumentsDomain::class)]
final readonly class CloseDeletedDocument
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Closes every card of the document.
     */
    public function handle(DocumentDeleted $deleted): void
    {
        $record = RecordReference::to(Document::class, $deleted->documentId)->toText();

        $this->commands->dispatch(new CloseDockItemsCommand($record, CloseDockItemsData::now()));
    }
}
