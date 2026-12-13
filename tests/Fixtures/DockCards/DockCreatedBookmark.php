<?php

declare(strict_types=1);

namespace Tests\Fixtures\DockCards;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatApi;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\CurrentInbox;

/**
 * Offers a new bookmark to the dock of the chat its agent works in; left out while Chat is off.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class DockCreatedBookmark
{
    public function __construct(private ChatApi $chat, private CurrentInbox $currentInbox) {}

    /**
     * Offers the bookmark; nothing when its writer works in no chat.
     */
    public function handle(BookmarkCreated $created): void
    {
        $dockable = new BookmarkDockable($created->bookmarkId);

        foreach ($this->currentInbox->id() as $inboxId) {
            $this->chat->dock($inboxId, $dockable);
        }
    }
}
