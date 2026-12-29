<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\NewestDisplay;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Chat\Broadcasts\ChatMessageShown;
use Domain\Chat\Data\MissedReplyData;
use Domain\Chat\Entries\ChatEntryReader;
use Domain\Chat\Support\ChatInboxReader;
use Domain\Chat\Support\ChatMemberCache;
use Domain\Chat\Support\ChatsBeingStarted;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Events\MessageUpdated;
use Illuminate\Contracts\Events\Dispatcher;
use Override;

/**
 * Sends the users in a chat what an agent wrote or changed there, as each of them sees it. What a user wrote is read by
 * the pages themselves, as the answer to sending it brings it.
 */
#[DisplayOnly]
final readonly class ShowChatMessage implements NewestDisplay
{
    public function __construct(
        private ChatMemberCache $members,
        private ChatInboxReader $inboxes,
        private ChatEntryReader $entries,
        private CurrentActor $current,
        private Dispatcher $events,
        private ChatsBeingStarted $starting,
    ) {}

    /**
     * Sends each user of the chat the message; nothing for a chat only agents are in, or one being started.
     */
    public function handle(MessageCreated|MessageUpdated $event): void
    {
        if ($event->isByViewer || $this->starting->includes($event->inboxId)) {
            return;
        }

        $viewerIds = $this->members->idsOf($event->inboxId);

        if ($viewerIds === []) {
            return;
        }

        foreach ($this->inboxes->findById($event->inboxId) as $inbox) {
            foreach ($viewerIds as $viewerId) {
                $this->current->actingAs($viewerId, fn () => $this->sendTo($viewerId, $inbox, $event->messageId));
            }
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function shownBy(object $event): Option
    {
        if (! $event instanceof MessageCreated && ! $event instanceof MessageUpdated) {
            return new None();
        }

        return Option::when(! $event->isByViewer, $event->messageId);
    }

    /**
     * Sends the user the message as they see it; nothing for one that was deleted since.
     */
    private function sendTo(string $viewerId, InboxContract $inbox, string $messageId): void
    {
        foreach ($this->entries->messageIn($inbox, $messageId) as $entry) {
            $missedReply = Option::when(
                $entry->isMissed,
                static fn (): MissedReplyData => MissedReplyData::fromEntry($entry),
            );

            $this->events->dispatch(new ChatMessageShown($viewerId, $inbox->id, $entry, $missedReply));
        }
    }
}
