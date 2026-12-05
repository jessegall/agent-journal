<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Loaders;

use Domain\Chat\Data\ChatItemsInput;
use Domain\Chat\Data\ChatItemsPageData;
use Domain\Chat\Repositories\Support\ChatWindowReader;
use Domain\Chat\Support\ChatCatalogue;

/**
 * The page of a chat's entries before the one named, for a window scrolled up, or the newest page; only for a chat the
 * viewer is attached to.
 */
final readonly class ChatItemsLoader
{
    public function __construct(private ChatCatalogue $chats, private ChatWindowReader $pages) {}

    public function __invoke(ChatItemsInput $input): ChatItemsPageData
    {
        if ($input->editorPosition === null) {
            $this->chats->attached($input->inboxId);
        } else {
            $this->chats->assertEditorAccess($input->inboxId, $input->editorPosition);
        }

        return $this->pages->entriesBefore($input->inboxId, $input->beforeId);
    }
}
