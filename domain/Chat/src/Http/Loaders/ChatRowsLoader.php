<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Loaders;

use Domain\Chat\Data\ChatRowsInput;
use Domain\Chat\Data\ChatRowsPageData;
use Domain\Chat\Repositories\Support\ChatWindowReader;
use Domain\Chat\Support\ChatDirectory;

/**
 * The page of a chat's entries before the one named, for a window scrolled up, or the newest page; only for a chat the
 * viewer is attached to.
 */
final readonly class ChatRowsLoader
{
    public function __construct(private ChatDirectory $chats, private ChatWindowReader $pages) {}

    public function __invoke(ChatRowsInput $input): ChatRowsPageData
    {
        if ($input->editorPlacement === null) {
            $this->chats->attached($input->inboxId);
        } else {
            $this->chats->assertEditorAccess($input->inboxId, $input->editorPlacement);
        }

        return $this->pages->entriesBefore($input->inboxId, $input->beforeId);
    }
}
