<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\ChronologicalPosition;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatEntryListData;
use Domain\Chat\Entries\ChatEntryCursor;
use Domain\Chat\Entries\ChatEntryPager;
use Domain\Chat\Entries\ChatEntryReader;
use Domain\Chat\Entries\Dtos\ChatEntryPage;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Override;

/**
 * One page of the chat the address names: the one its cursor asks for, else the one with the first message the viewer has
 * not read, else the newest.
 *
 * @implements PageResolver<ChatEntryListData>
 */
final readonly class ChatEntriesDataResolver implements PageResolver
{
    public function __construct(
        private ChatRequest $request,
        private CurrentActor $current,
        private ChatEntryPager $pager,
        private ChatEntryReader $reader,
        private InboxesApi $inboxes,
    ) {}

    /**
     * The page as the viewer sees it, the oldest entry first.
     */
    #[Override]
    public function resolve(): ChatEntryListData
    {
        $inbox = $this->request->record();

        $page = $this->request->entryCursor()
            ->map(fn (ChatEntryCursor $cursor): ChatEntryPage => $this->pager->at($inbox, $cursor))
            ->getOrCall(fn (): ChatEntryPage => $this->firstPageOf($inbox));

        return $this->reader->listOf($inbox, $page);
    }

    /**
     * The page a chat opens with.
     */
    private function firstPageOf(Inbox $inbox): ChatEntryPage
    {
        return $this->inboxes->firstUnreadMessageOf($inbox->id, $this->current->actor())
            ->map(ChronologicalPosition::of(...))
            ->map(fn (ChronologicalPosition $position): ChatEntryPage => $this->pager->around($inbox, $position))
            ->getOrCall(fn (): ChatEntryPage => $this->pager->newest($inbox));
    }
}
