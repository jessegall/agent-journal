<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Contracts\ConversationChat;
use Domain\Chat\Data\ChatEntryListData;
use Domain\Chat\Entries\ChatEntryPager;
use Domain\Chat\Entries\ChatEntryReader;
use Domain\Chat\Entries\Dto\ChatEntryPage;
use Domain\Chat\Support\ShownMessageOpener;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\MessageFilters;
use Override;

/**
 * One page of the chat: the one its cursor or message names, else the newest.
 *
 * @implements PageResolver<ChatEntryListData>
 */
final readonly class ChatEntriesDataResolver implements PageResolver
{
    public function __construct(
        private ConversationChat $chat,
        private ChatEntryPager $pager,
        private ChatEntryReader $reader,
        private ShownMessageOpener $opener,
        private InboxesApi $inboxes,
        private CurrentActor $current,
    ) {}

    /**
     * The page as the viewer sees it, the oldest entry first.
     */
    #[Override]
    public function resolve(): ChatEntryListData
    {
        $inbox = $this->chat->record();

        foreach ($this->chat->entryCursor() as $cursor) {
            return $this->shownPage($inbox, $this->pager->at($inbox, $cursor));
        }

        foreach ($this->chat->openedMessageId() as $messageId) {
            $filters = MessageFilters::inInbox($inbox->id)->only([$messageId]);

            foreach ($this->inboxes->messageHeaders($filters) as $message) {
                return $this->pageAround($inbox, $message);
            }
        }

        return $this->firstPageOf($inbox);
    }

    /**
     * The entries of the page, whose messages the viewer has read from then on.
     */
    private function shownPage(InboxContract $inbox, ChatEntryPage $page): ChatEntryListData
    {
        $entries = $this->reader->listOf($inbox, $page);

        $this->opener->open($inbox, $page);

        return $entries;
    }

    /**
     * The page that stands around the message, with that message as the place it opens at.
     */
    private function pageAround(InboxContract $inbox, MessageHeader $message): ChatEntryListData
    {
        $position = ChronologicalPosition::at($message->createdAt, $message->id);

        return $this->shownPage($inbox, $this->pager->around($inbox, $position))->openedAt($message->id);
    }

    /**
     * The page a chat opens with: the one with the newest reply the viewer has not seen, else the newest one, which an
     * open page always gets. Every unread message that is no such reply is taken as read.
     */
    private function firstPageOf(InboxContract $inbox): ChatEntryListData
    {
        $missed = $this->current->acting()->flatMap($this->readAllButReplies($inbox, ?));
        $newest = $this->pager->newest($inbox);

        if (! $this->chat->isOpening()) {
            return $this->shownPage($inbox, $newest);
        }

        foreach ($missed as $reply) {
            if (! in_array($reply->id, $newest->messageIds(), true)) {
                return $this->pageAround($inbox, $reply);
            }

            return $this->shownPage($inbox, $newest)->openedAt($reply->id);
        }

        return $this->shownPage($inbox, $newest);
    }

    /**
     * Takes every unread message of the chat as read, but for the replies to the viewer.
     *
     * @param  InboxContract  $inbox
     * @param  Actor  $viewer
     * @return Option<MessageHeader> the newest of those replies
     */
    private function readAllButReplies(InboxContract $inbox, Actor $viewer): Option
    {
        $filters = MessageFilters::inInbox($inbox->id)->unreadBy($viewer);
        $unread = $this->inboxes->messageHeaders($filters);

        if ($unread->isEmpty()) {
            return new None();
        }

        $replies = $this->inboxes->messageHeaders($filters->replyingTo($viewer));
        $versions = $unread->diffKeys($replies)->pluck('version', 'id')->all();

        $this->inboxes->read([$inbox->id], $versions);

        return Option::fromValue($replies->sortBy('number')->last());
    }
}
