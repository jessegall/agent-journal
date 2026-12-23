<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use Domain\Chat\Broadcasts\ChatStepShown;
use Domain\Chat\Entries\ChatEntryReader;
use Domain\Chat\Events\ChatMarkCreated;
use Domain\Chat\Events\ChatMarkUpdated;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\ChatInboxReader;
use Domain\Chat\Support\ChatViewerReader;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Sends the line of a step an agent took to the open pages of its chat, when it is new and when it learns a detail.
 */
#[DisplayOnly]
final readonly class ShowChatStep
{
    public function __construct(
        private ChatInboxReader $inboxes,
        private ChatEntryReader $entries,
        private Dispatcher $events,
    ) {}

    /**
     * Sends the step to the viewers of its chat; nothing for a mark of anything else, and nothing without a viewer.
     */
    public function handle(ChatMarkCreated|ChatMarkUpdated $event): void
    {
        if (! $event->isStep) {
            return;
        }

        foreach (ChatMark::findById($event->markId) as $mark) {
            foreach ($this->inboxes->findById($event->inboxId) as $inbox) {
                $this->show($mark, $inbox);
            }
        }
    }

    /**
     * Sends the line of the mark to the members of the chat but the agent that made it.
     */
    private function show(ChatMark $mark, InboxContract $inbox): void
    {
        $viewerIds = ChatViewerReader::idsIn($inbox, $mark->actor_id);

        if ($viewerIds === []) {
            return;
        }

        foreach ($this->entries->stepOf($inbox, $mark, $viewerIds[0]) as $entry) {
            $this->events->dispatch(new ChatStepShown($viewerIds, $inbox->id, $entry));
        }
    }
}
