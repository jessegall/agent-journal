<?php

declare(strict_types=1);

namespace Tests\Fixtures\DockCards;

use Domain\Chat\Contracts\ChatApi;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\CurrentInbox;

/**
 * Offers a new bookmark to the dock of the chat its agent works in; left out while Chat is off.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class DockCreatedBookmark implements Job
{
    public function __construct(public string $bookmarkId) {}

    /**
     * Offers the bookmark; nothing when its writer works in no chat.
     */
    public function handle(ChatApi $chat, CurrentInbox $currentInbox): void
    {
        $dockable = new BookmarkDockable($this->bookmarkId);

        foreach ($currentInbox->id() as $inboxId) {
            $chat->dock($inboxId, $dockable);
        }
    }
}
