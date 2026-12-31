<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Ids;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use Carbon\CarbonImmutable;
use Domain\Chat\Data\ChatEntryChangesData;
use Domain\Chat\Data\ChatEntryData;
use Domain\Chat\Data\ChatEntryListData;
use Domain\Chat\Data\ChatMessageEntryData;
use Domain\Chat\Entries\Dto\ChatEntryPage;
use Domain\Chat\Entries\Dto\ShownStep;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\ChatAgentReader;
use Domain\Chat\Support\RecordMomentRegistry;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Makes the entries of a page of a chat as the viewer sees them, reading what belongs to that page alone.
 */
#[Scoped]
final readonly class ChatEntryReader
{
    public function __construct(
        private CurrentActor $current,
        private ChatAgentReader $chatAgents,
        private InboxesApi $inboxes,
        private ChatEntryFactoryReader $factories,
        private RecordTypeRegistry $recordTypes,
        private RecordMomentRegistry $moments,
    ) {}

    /**
     * The entries of the page in their order.
     */
    public function listOf(InboxContract $inbox, ChatEntryPage $page): ChatEntryListData
    {
        $cursor = $this->cursorOf($inbox);
        $items = $this->itemsOf($inbox, $page, $cursor);

        $recordLineIds = $page->recordLines()->recordIds();

        $recordLines = array_filter(
            $items,
            static fn (ChatEntryData $item): bool => in_array($item->id, $recordLineIds, true),
        );

        $holding = $cursor->holding(array_values($recordLines));

        return ChatEntryListData::ofPage($inbox->id, $page, $items, $holding->toText());
    }

    /**
     * The entries of the changed part of the page the viewer does not hold yet, with the ids of all that stand in the
     * page. A record that made no entry does not stand there, such as a message with a child agent that is gone.
     *
     * @param  InboxContract  $inbox
     * @param  ChatEntryPage  $page
     * @param  ChatEntryPage  $changed
     * @param  ChatChangeCursor  $cursor
     * @param  Option<ChatChangeCursor>  $lastRead  how far the viewer holds the entries; none for one that needs all
     * @return ChatEntryChangesData
     */
    public function changesOf(
        InboxContract $inbox,
        ChatEntryPage $page,
        ChatEntryPage $changed,
        ChatChangeCursor $cursor,
        Option $lastRead = new None(),
    ): ChatEntryChangesData {
        $items = $this->itemsOf($inbox, $changed, $cursor);

        $unseen = $lastRead->map(
            static fn (ChatChangeCursor $held): array => $held->lackedIn($items),
        )->getOrElse($items);

        $holding = $cursor->holding($items);

        $madeIds = array_map(static fn (ChatEntryData $item): string => $item->id, $items);
        $emptyIds = array_diff($changed->recordIds(), $madeIds);
        $shown = $page->keeping(array_values(array_diff($page->recordIds(), $emptyIds)));

        return ChatEntryChangesData::ofPage($inbox->id, $shown, $unseen, $holding->toText());
    }

    /**
     * The newest messages of the inbox as the viewer sees them, at most this many, the oldest first.
     *
     * @param  InboxContract  $inbox
     * @param  int  $most
     * @return list<ChatMessageEntryData>
     */
    public function newestMessagesIn(InboxContract $inbox, int $most): array
    {
        return $this->messagesAs($inbox, MessageFilters::inInbox($inbox->id)->last($most));
    }

    /**
     * The newest narration of the inbox as the viewer sees it, at most this many, the oldest first.
     *
     * @param  InboxContract  $inbox
     * @param  int  $most
     * @return list<ChatMessageEntryData>
     */
    public function newestNarrationIn(InboxContract $inbox, int $most): array
    {
        return $this->messagesAs($inbox, MessageFilters::inInbox($inbox->id)->narration()->last($most));
    }

    /**
     * The messages the filters leave of the inbox, as the viewer sees them.
     *
     * @param  InboxContract  $inbox
     * @param  MessageFilters  $filters
     * @return list<ChatMessageEntryData>
     */
    private function messagesAs(InboxContract $inbox, MessageFilters $filters): array
    {
        $records = $this->inboxes->findMessages($filters, new MessageHeaders())->values();
        $page = new ChatEntryPage($records, new None(), hasNewer: false);
        $entries = $this->entriesOf($records, $inbox, $page);

        return array_values(array_filter(
            $entries,
            static fn (ChatEntryData $entry): bool => $entry instanceof ChatMessageEntryData,
        ));
    }

    /**
     * The entry of one message as the viewer sees it; none for one that is deleted.
     *
     * @param  InboxContract  $inbox
     * @param  string  $messageId
     * @return Option<ChatMessageEntryData>
     */
    public function messageIn(InboxContract $inbox, string $messageId): Option
    {
        $filters = MessageFilters::inInbox($inbox->id)->only($messageId);
        $records = $this->inboxes->findMessages($filters, new MessageHeaders())->values();
        $page = new ChatEntryPage($records, new None(), hasNewer: false);
        $entries = $this->entriesOf($records, $inbox, $page);

        return Option::fromValue(array_find(
            $entries,
            static fn (ChatEntryData $entry): bool => $entry instanceof ChatMessageEntryData,
        ));
    }

    /**
     * The line of a step an agent took for the viewers, who are members of the chat but not the agent itself. They see
     * the same line, but for what a search found: of that each sees only the records it may open.
     *
     * @param  InboxContract  $inbox
     * @param  string  $markId
     * @param  non-empty-list<string>  $viewerIds
     * @return list<ShownStep>
     */
    public function stepsFor(InboxContract $inbox, string $markId, array $viewerIds): array
    {
        $steps = [];

        foreach (ChatMark::findById($markId) as $mark) {
            $showsRecord = $this->mayDifferByViewer($mark);
            $isPersonal = $showsRecord || $mark->foundSearch()->isDefined();
            $groups = $this->viewerGroups($isPersonal, $viewerIds);
            $firstIds = array_column($groups, 0);
            $page = new ChatEntryPage(new Collection([$mark]), new None(), hasNewer: false);

            $factories = $this->factoriesOfPage($showsRecord, $inbox, $page, $firstIds);

            foreach ($groups as $groupIds) {
                foreach ($factories[$groupIds[0]]->entryOf($mark) as $entry) {
                    $steps[] = new ShownStep($groupIds, $entry);
                }
            }
        }

        return $steps;
    }

    /**
     * Whether the line of the mark shows a record that not every viewer may read, or one drawn with another record.
     */
    private function mayDifferByViewer(ChatMark $mark): bool
    {
        $types = $this->recordTypes->viewerOnlyTypes();

        return $mark->openedRecord()->filter(self::isOfTypes(?, $types))->isDefined()
            || $mark->record()->filter($this->isShownApart(?, $types))->isDefined();
    }

    /**
     * The factory of each viewer, its cards read as that viewer.
     *
     * @param  InboxContract  $inbox
     * @param  ChatEntryPage  $page
     * @param  list<string>  $viewerIds
     * @return array<string, ChatEntryFactory>
     */
    private function factoriesAsEach(InboxContract $inbox, ChatEntryPage $page, array $viewerIds): array
    {
        $factories = [];

        foreach ($viewerIds as $viewerId) {
            $factories[$viewerId] = $this->current->actingAs($viewerId, fn () => $this->factories->factoryFor(
                $inbox,
                $page,
                new Collection(),
                $viewerId,
                isAgentAway: false,
            ));
        }

        return $factories;
    }

    /**
     * How far a read of the chat now holds its entries.
     */
    public function cursorOf(InboxContract $inbox): ChatChangeCursor
    {
        $isAgentAway = $this->chatAgents->isAgentAway($inbox);

        return ChatChangeCursor::of($inbox, CarbonImmutable::now(), $isAgentAway);
    }

    /**
     * The entries of the page in their order as the viewer sees them, with the facts of the chat the cursor holds.
     *
     * @param  InboxContract  $inbox
     * @param  ChatEntryPage  $page
     * @param  ChatChangeCursor  $cursor
     * @return list<ChatEntryData>
     */
    private function itemsOf(InboxContract $inbox, ChatEntryPage $page, ChatChangeCursor $cursor): array
    {
        $viewer = $this->current->actor();
        $messages = $this->messagesOf($inbox, $page, $viewer);

        $factory = $this->factories->factoryFor(
            $inbox,
            $page,
            $messages,
            $viewer->actorId(),
            $cursor->isAgentAway,
            missedIds: $this->missedIdsOf($inbox, $viewer, $messages),
        );

        $items = [];

        foreach ($page->records as $record) {
            foreach (self::shownRecordOf($record, $messages) as $shown) {
                $items = [...$items, ...$factory->entryOf($shown)];
            }
        }

        return $items;
    }

    /**
     * The replies to the viewer and the important messages that were not on the screen yet.
     *
     * @param  InboxContract  $inbox
     * @param  Actor  $viewer
     * @param  Collection<string, covariant MessageContract>  $messages
     * @return list<string>
     */
    private function missedIdsOf(InboxContract $inbox, Actor $viewer, Collection $messages): array
    {
        $meantIds = $messages->filter(self::isMeantFor(?, $viewer))->keys()->values()->all();

        if ($meantIds === []) {
            return [];
        }

        $filters = MessageFilters::inInbox($inbox->id)->only($meantIds)->unreadBy($viewer);

        return $this->inboxes->findMessages($filters, new Ids());
    }

    /**
     * Whether the message answers one of the viewer, or is important.
     */
    private static function isMeantFor(MessageContract $message, Actor $viewer): bool
    {
        return $message->isImportant || $message->quotedMessage()
            ->filter(static fn (MessageContract $quoted): bool => $quoted->actorId === $viewer->actorId())
            ->isDefined();
    }

    /**
     * What the entry of the record is made from: the mark itself, or the whole message; none for a message deleted since.
     *
     * @param  MessageHeader|ChatMark  $record
     * @param  Collection<string, covariant MessageContract>  $messages
     * @return Option<MessageContract|ChatMark>
     */
    private static function shownRecordOf(MessageHeader|ChatMark $record, Collection $messages): Option
    {
        if ($record instanceof ChatMark) {
            return new Some($record);
        }

        return Option::fromValue($messages->get($record->id));
    }

    /**
     * The messages of the page with all that shows with them, read at once.
     *
     * @param  InboxContract  $inbox
     * @param  ChatEntryPage  $page
     * @param  Actor  $viewer
     * @return Collection<string, covariant MessageContract>
     */
    private function messagesOf(InboxContract $inbox, ChatEntryPage $page, Actor $viewer): Collection
    {
        $filters = MessageFilters::inInbox($inbox->id)
            ->only($page->messageIds())
            ->withQuoteAndFiles()
            ->withReactions()
            ->withDelivery($viewer);

        return $this->inboxes->findMessages($filters);
    }

    /**
     * The entries of the records.
     *
     * @param  Collection<array-key, mixed>  $records
     * @param  InboxContract  $inbox
     * @param  ChatEntryPage  $page
     * @return list<ChatEntryData>
     */
    private function entriesOf(Collection $records, InboxContract $inbox, ChatEntryPage $page): array
    {
        if ($records->isEmpty()) {
            return [];
        }

        return $this->itemsOf($inbox, $page, $this->cursorOf($inbox));
    }

    /**
     * The viewers who are answered together.
     *
     * @param  bool  $isPersonal
     * @param  non-empty-list<string>  $viewerIds
     * @return non-empty-list<non-empty-list<string>>
     */
    private function viewerGroups(bool $isPersonal, array $viewerIds): array
    {
        if (! $isPersonal) {
            return [$viewerIds];
        }

        return array_chunk($viewerIds, 1);
    }

    /**
     * The factories of the entries on the page.
     *
     * @param  bool  $showsRecord
     * @param  InboxContract  $inbox
     * @param  ChatEntryPage  $page
     * @param  non-empty-list<string>  $firstIds
     * @return array<string, ChatEntryFactory>
     */
    private function factoriesOfPage(
        bool $showsRecord,
        InboxContract $inbox,
        ChatEntryPage $page,
        array $firstIds,
    ): array
    {
        if ($showsRecord) {
            return $this->factoriesAsEach($inbox, $page, $firstIds);
        }

        return $this->factories->factoriesFor($inbox, $page, new Collection(), $firstIds, isAgentAway: false);
    }

    /**
     * Whether the record is of one of the types.
     *
     * @param  RecordReference  $record
     * @param  list<string>  $types
     * @return bool
     */
    private static function isOfTypes(RecordReference $record, array $types): bool
    {
        return in_array($record->type, $types, true);
    }

    /**
     * Whether the record is not read by every viewer, or is drawn with another record.
     *
     * @param  RecordReference  $record
     * @param  list<string>  $types
     * @return bool
     */
    private function isShownApart(RecordReference $record, array $types): bool
    {
        return self::isOfTypes($record, $types) || $this->moments->isDrawn($record);
    }
}
