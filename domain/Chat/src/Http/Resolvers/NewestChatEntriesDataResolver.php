<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Contracts\ChatStepEvent;
use Domain\Chat\Contracts\ConversationChat;
use Domain\Chat\Data\ChatEntryChangesData;
use Domain\Chat\Entries\ChatChangeCursor;
use Domain\Chat\Entries\ChatEntryPager;
use Domain\Chat\Entries\ChatEntryReader;
use Domain\Chat\Entries\Dto\ChatEntryPage;
use Domain\Chat\Events\ChatEvent;
use Domain\Chat\Events\StartedAgentGoneEvent;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Chat\Support\RecordMomentRegistry;
use Domain\Chat\Support\ShownMessageOpener;
use Domain\Core\Inboxes\Contracts\MessageLineEvent;
use Domain\Core\Inboxes\Events\InboxEvent;
use Domain\Core\Inboxes\Events\MessageEvent;
use Domain\Core\Inboxes\Events\MessageReactionEvent;
use Domain\Core\Inboxes\Models\Inbox;
use Override;

/**
 * What changed among the newest entries of the chat since the page last read them, read as something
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
        private readonly ConversationChat $chat,
        private readonly ChatEntryPager $pager,
        private readonly ChatEntryReader $reader,
        private readonly ShownMessageOpener $opener,
        private readonly RecordCardRegistry $cards,
        private readonly RecordMomentRegistry $moments,
        private readonly CurrentActor $current,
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
        if ($this->chat->isOpening()) {
            return new None();
        }

        $inbox = $this->chat->record();
        $page = $this->newestPage();
        $cursor = $this->reader->cursorOf($inbox);

        $lastRead = $this->lastReadOf($page, $cursor);

        $changed = $lastRead
            ->map(
                fn (ChatChangeCursor $held): ChatEntryPage => $this->pager->changedIn($inbox, $page, $held->checkedAt),
            )
            ->getOrElse($page);

        $changes = $this->reader->changesOf($inbox, $page, $changed, $cursor, $lastRead);

        $this->opener->open($inbox, $changed);

        return new Some($changes);
    }

    /**
     * The broadcasts after which the entries are read again: what happens in the chat itself, in the other chats it shows
     * a box of, and in each record one of its entries shows as a card. A step, and that somebody read a message, come in a
     * broadcast of their own to the members; who only reads along reads again for them.
     *
     * @return list<string>
     */
    public function reloadEvents(): array
    {
        $place = $this->chat->place();
        $marks = $this->newestPage()->marks();

        $ofChat = [
            InboxEvent::class,
            ChatEvent::class,
            MessageReactionEvent::class,
            StartedAgentGoneEvent::class,
            ...($this->isViewerMember() ? [MessageLineEvent::class] : [MessageEvent::class, ChatStepEvent::class]),
        ];

        $events = DataResolver::broadcastNamesAt($ofChat, [$place]);

        $boxed = $marks->filter(static fn (ChatMark $mark): bool => $mark->isMessageBox())
            ->map(static fn (ChatMark $box): string => $box->boxedInboxId())
            ->unique();

        foreach ($boxed as $inboxId) {
            $events[] = DataResolver::broadcastNameAt(MessageEvent::class, RecordReference::to(Inbox::class, $inboxId));
        }

        $records = $this->newestPage()->cardRecords();
        $all = [...$events, ...$this->cards->eventsOf($records), ...$this->moments->eventsOf($records)];

        return array_values(array_unique($all));
    }

    /**
     * Whether the viewer is in the chat, rather than reading along.
     */
    private function isViewerMember(): bool
    {
        return in_array($this->current->actor()->actorId(), $this->chat->record()->memberActorIds(), true);
    }

    /**
     * The newest entries of the chat.
     */
    private function newestPage(): ChatEntryPage
    {
        return $this->page ??= $this->pager->newest($this->chat->record());
    }

    /**
     * The cursor the page sent, when only the entries changed since make the difference to the page now.
     *
     * @param  ChatEntryPage  $page
     * @param  ChatChangeCursor  $cursor
     * @return Option<ChatChangeCursor>
     */
    private function lastReadOf(ChatEntryPage $page, ChatChangeCursor $cursor): Option
    {
        return $this->chat->changeCursor()
            ->filter($cursor->continues(...))
            ->filter(static fn (ChatChangeCursor $held): bool => $page->holdsEverythingSince($held->checkedAt));
    }
}
