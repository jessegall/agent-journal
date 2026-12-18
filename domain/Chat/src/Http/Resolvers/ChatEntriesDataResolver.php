<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Domains\ChronologicalPosition;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatEntryListData;
use Domain\Chat\Entries\ChatEntryPager;
use Domain\Chat\Entries\ChatEntryReader;
use Domain\Chat\Entries\Dto\ChatEntryPage;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Resources\MessageResource;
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
    ) {}

    /**
     * The page as the viewer sees it, the oldest entry first.
     */
    #[Override]
    public function resolve(): ChatEntryListData
    {
        $inbox = $this->request->record();

        $page = $this->request->entryCursor()
            ->map($this->pager->at($inbox, ?))
            ->getOrCall(fn (): ChatEntryPage => $this->firstPageOf($inbox));

        return $this->reader->listOf($inbox, $page);
    }

    /**
     * The page a chat opens with.
     */
    private function firstPageOf(InboxResource $inbox): ChatEntryPage
    {
        return $this->request->firstUnreadMessage()
            ->map(self::positionOf(...))
            ->map($this->pager->around($inbox, ?))
            ->getOrCall(fn (): ChatEntryPage => $this->pager->newest($inbox));
    }

    /**
     * The place in time of a message.
     */
    private static function positionOf(MessageResource $message): ChronologicalPosition
    {
        return ChronologicalPosition::at($message->createdAt, $message->id);
    }
}
