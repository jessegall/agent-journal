<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\ChronologicalPosition;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatEntryListData;
use Domain\Chat\Entries\ChatEntryPager;
use Domain\Chat\Entries\ChatEntryReader;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\MessageFilters;
use Override;

/**
 * One page of the chat the address names: the one its cursor or message names, else the newest.
 *
 * @implements PageResolver<ChatEntryListData>
 */
final readonly class ChatEntriesDataResolver implements PageResolver
{
    public function __construct(
        private ChatRequest $request,
        private ChatEntryPager $pager,
        private ChatEntryReader $reader,
        private InboxesApi $inboxes,
        private CurrentActor $current,
    ) {}

    /**
     * The page as the viewer sees it, the oldest entry first.
     */
    #[Override]
    public function resolve(): ChatEntryListData
    {
        $inbox = $this->request->record();

        foreach ($this->request->entryCursor() as $cursor) {
            return $this->reader->listOf($inbox, $this->pager->at($inbox, $cursor));
        }

        foreach ($this->request->openedMessageId() as $messageId) {
            $filters = MessageFilters::inInbox($inbox->id)->only([$messageId]);

            foreach ($this->inboxes->messageHeaders($filters) as $message) {
                return $this->pageAround($inbox, $message);
            }
        }

        return $this->firstPageOf($inbox);
    }

    /**
     * The page that stands around the message, with that message as the place it opens at.
     */
    private function pageAround(InboxContract $inbox, MessageHeader $message): ChatEntryListData
    {
        $position = ChronologicalPosition::at($message->createdAt, $message->id);

        return $this->reader->listOf($inbox, $this->pager->around($inbox, $position))->openedAt($message->id);
    }

    /**
     * The page a chat opens with: its newest messages, with every message the viewer had not read taken as read, so a
     * chat left for a night opens at its end instead of hundreds of messages back.
     */
    private function firstPageOf(InboxContract $inbox): ChatEntryListData
    {
        foreach ($this->current->acting() as $viewer) {
            $filters = MessageFilters::inInbox($inbox->id)->unreadBy($viewer);
            $unread = $this->inboxes->messageHeaders($filters);
            $versions = $unread->pluck('version', 'id')->all();

            $this->inboxes->read([$inbox->id], $versions);
        }

        return $this->reader->listOf($inbox, $this->pager->newest($inbox));
    }
}
