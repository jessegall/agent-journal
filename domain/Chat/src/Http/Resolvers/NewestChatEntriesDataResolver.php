<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatEntryChangesData;
use Domain\Chat\Entries\ChatChangeCursor;
use Domain\Chat\Entries\ChatEntryPager;
use Domain\Chat\Entries\ChatEntryReader;
use Domain\Chat\Entries\Dto\ChatEntryPage;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Events\SubagentWorkEvent;
use Domain\Chat\Http\Layouts\ChatPageLayout;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Chat\Support\RecordMomentRegistry;
use Domain\Core\Inboxes\Events\MessageEvent;
use Domain\Core\Inboxes\Models\Inbox;
use Inertia\Support\Header;
use Override;

/**
 * What changed among the newest entries of the chat the address names since the page last read them, read as something
 * happens in that chat or in a record the entries show. A visit of the page sends none, as it brings a page of the chat
 * already.
 *
 * @implements PageResolver<Option<ChatEntryChangesData>>
 */
final class NewestChatEntriesDataResolver implements PageResolver
{
    /**
     * The newest entries, read once for the request.
     */
    private ChatEntryPage $page;

    public function __construct(
        private readonly ChatRequest $request,
        private readonly ChatEntryPager $pager,
        private readonly ChatEntryReader $reader,
        private readonly RecordCardRegistry $cards,
        private readonly RecordMomentRegistry $moments,
    ) {}

    /**
     * The newest entries made or changed since the cursor the page sent, or all of them when the cursor is unknown, of
     * other facts of the chat, or older than the newest page; none on a visit.
     *
     * @return Option<ChatEntryChangesData>
     */
    #[Override]
    public function resolve(): Option
    {
        if (! $this->request->hasHeader(Header::PARTIAL_ONLY)) {
            return new None();
        }

        $inbox = $this->request->record();
        $page = $this->newestPage();
        $cursor = $this->reader->cursorOf($inbox);

        $earlier = $this->earlierCursorOf($page, $cursor);

        $changed = $earlier
            ->map(fn (ChatChangeCursor $held): ChatEntryPage => $this->pager->changedIn($inbox, $page, $held->checkedAt))
            ->getOrElse($page);

        return new Some($this->reader->changesOf($inbox, $page, $changed, $cursor, $earlier));
    }

    /**
     * The broadcasts after which the entries are read again: what happens in the chat itself, in the other chats it shows
     * a box of, and in each record one of its entries shows.
     *
     * @return list<string>
     */
    public function reloadEvents(): array
    {
        $chat = $this->request->place();
        $marks = $this->newestPage()->marks();
        $events = DataResolver::broadcastNamesAt(ChatPageLayout::CONVERSATION_EVENTS, [$chat]);

        $boxes = $marks->filter(static fn (ChatMark $mark): bool => $mark->isMessageBox())->pluck('subject')->unique();

        foreach ($boxes as $inboxId) {
            $events[] = DataResolver::broadcastNameAt(MessageEvent::class, RecordReference::to(Inbox::class, $inboxId));
        }

        if ($marks->contains(static fn (ChatMark $mark): bool => $mark->type->is(ChatMarkType::SubagentMessage))) {
            $events[] = DataResolver::broadcastNameAt(SubagentWorkEvent::class, $chat);
        }

        $records = ChatEntryReader::recordsOf($marks);

        return array_values(array_unique([
            ...$events,
            ...$this->cards->eventsOf($records),
            ...$this->moments->eventsOf($records),
        ]));
    }

    /**
     * The newest entries of the chat.
     */
    private function newestPage(): ChatEntryPage
    {
        return $this->page ??= $this->pager->newest($this->request->record());
    }

    /**
     * The cursor the page sent, when only the entries changed since make the difference to the page now.
     *
     * @param  ChatEntryPage  $page
     * @param  ChatChangeCursor  $cursor
     * @return Option<ChatChangeCursor>
     */
    private function earlierCursorOf(ChatEntryPage $page, ChatChangeCursor $cursor): Option
    {
        return $this->request->changeCursor()
            ->filter($cursor->continues(...))
            ->filter(static fn (ChatChangeCursor $earlier): bool => $page->holdsEverythingSince($earlier->checkedAt));
    }
}
