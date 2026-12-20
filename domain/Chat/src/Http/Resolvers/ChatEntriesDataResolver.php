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
use Domain\Core\Inboxes\MessageFilters;
use Override;

/**
 * One page of the chat the address names: the one its cursor names, else the one with the first message the viewer has
 * not read, else the newest.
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

        return $this->firstPageOf($inbox);
    }

    /**
     * The page a chat opens with: around the first message the viewer has not read, or the newest. That message is looked
     * up first, as reading the page opens it.
     */
    private function firstPageOf(InboxContract $inbox): ChatEntryListData
    {
        $filters = MessageFilters::inInbox($inbox->id)->unreadBy($this->current->actor());

        foreach ($this->inboxes->messageHeaders($filters->first(1)) as $firstUnread) {
            $position = ChronologicalPosition::at($firstUnread->createdAt, $firstUnread->id);
            $page = $this->pager->around($inbox, $position);

            return $this->reader->listOf($inbox, $page)->openedAt($firstUnread->id);
        }

        return $this->reader->listOf($inbox, $this->pager->newest($inbox));
    }
}
