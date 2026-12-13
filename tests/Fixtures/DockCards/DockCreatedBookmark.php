<?php

declare(strict_types=1);

namespace Tests\Fixtures\DockCards;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\OfferDockItem\OfferDockItemCommand;
use Domain\Chat\Data\OfferDockItemData;
use Domain\Core\Agents\CurrentInbox;

/**
 * Offers a new bookmark to the dock of the chat its agent works in; left out while Chat is off.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class DockCreatedBookmark
{
    public function __construct(private CommandBus $commands, private CurrentInbox $currentInbox) {}

    /**
     * Offers the bookmark; nothing when its writer works in no chat.
     */
    public function handle(BookmarkCreated $created): void
    {
        $record = RecordReference::to(Bookmark::class, $created->bookmarkId)->toText();
        $data = OfferDockItemData::from(['record' => $record]);

        foreach ($this->currentInbox->id() as $inboxId) {
            $this->commands->dispatch(new OfferDockItemCommand($inboxId, $data));
        }
    }
}
