<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Actors\JournalActor;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use Domain\Chat\Data\ChatAuthorData;
use Domain\Chat\Data\ChatEntryChangesData;
use Domain\Chat\Data\ChatEntryData;
use Domain\Chat\Data\ChatEntryListData;
use Domain\Chat\Dto\SubagentTalk;
use Domain\Chat\Entries\Dto\ChatEntryPage;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\ChatAgentReader;
use Domain\Chat\Support\InsertedTextNames;
use Domain\Chat\Support\MarkRegistry;
use Domain\Chat\Support\MarkSummary;
use Domain\Chat\Support\RecordCardAuthorReader;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Chat\Support\RecordMomentRegistry;
use Domain\Chat\Support\RecordNumberWriter;
use Domain\Chat\Support\RecordPanelRegistry;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Models\Message;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;

/**
 * Makes the entries of a page of a chat as the viewer sees them, reading what belongs to that page alone: its authors, the
 * messages it answers, files, reactions, readers and cards.
 */
final readonly class ChatEntryReader
{
    public function __construct(
        private CurrentActor $current,
        private AgentsApi $agents,
        private RecordCardRegistry $cards,
        private MarkSummary $summaries,
        private DriverRegistry $drivers,
        private ChatAgentReader $chatAgents,
        private InboxesApi $inboxes,
        private MarkRegistry $marks,
        private RecordNumberWriter $numbers,
        private RecordPanelRegistry $panels,
        private MessageBoxReader $boxes,
        private InsertedTextNames $insertedTexts,
        private LinkReader $links,
        private SubagentTalkReader $talks,
        private RecordMomentRegistry $moments,
        private ActorNameReader $names,
        private UserReader $users,
        private RecordCardAuthorReader $cardAuthors,
    ) {}

    /**
     * The entries of the page in their order, which opens its messages for the viewer.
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
     * page.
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
        $unseen = $lastRead->map(static fn (ChatChangeCursor $held): array => $held->lackedIn($items))->getOrElse($items);
        $holding = $cursor->holding($items);

        return ChatEntryChangesData::ofPage($inbox->id, $page, $unseen, $holding->toText());
    }

    /**
     * The line of a step an agent took, as each member of the chat but the agent itself sees it.
     *
     * @param  InboxContract  $inbox
     * @param  string  $markId
     * @param  string  $viewerId  one of those members
     * @return Option<ChatEntryData>
     */
    public function stepOf(InboxContract $inbox, string $markId, string $viewerId): Option
    {
        return ChatMark::findById($markId)->flatMap($this->entryOf($inbox, ?, $viewerId));
    }

    /**
     * One mark as the viewer sees it, read without the entries around it.
     *
     * @param  InboxContract  $inbox
     * @param  ChatMark  $mark
     * @param  string  $viewerId
     * @return Option<ChatEntryData>
     */
    private function entryOf(InboxContract $inbox, ChatMark $mark, string $viewerId): Option
    {
        $page = new ChatEntryPage(new Collection([$mark]), new None(), hasNewer: false);

        return $this->factoryFor($inbox, $page, new Collection(), $viewerId, isAgentAway: false)->entryOf($mark);
    }

    /**
     * How far a read of the chat now holds its entries.
     */
    public function cursorOf(InboxContract $inbox): ChatChangeCursor
    {
        $isAgentAway = $this->chatAgents->isAgentAway($inbox);

        return ChatChangeCursor::of($inbox, Date::now(), $isAgentAway);
    }

    /**
     * The records the marks show or open.
     *
     * @param  Collection<int, ChatMark>  $marks
     * @return list<RecordReference>
     */
    public static function recordsOf(Collection $marks): array
    {
        return $marks->flatMap(
            static fn (ChatMark $mark): array => [...$mark->record(), ...$mark->openedRecord()],
        )->values()->all();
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

        $factory = $this->factoryFor(
            $inbox,
            $page,
            $messages,
            $viewer->actorId(),
            $cursor->isAgentAway,
            missedIds: $this->readShown($inbox, $viewer, $messages),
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
     * Records the version of each unread message on this page, but for the replies to the viewer: the browser says when
     * one of those was on the screen.
     *
     * @param  InboxContract  $inbox
     * @param  Actor  $viewer
     * @param  Collection<string, covariant MessageContract>  $messages
     * @return list<string> the ids of those replies
     */
    private function readShown(InboxContract $inbox, Actor $viewer, Collection $messages): array
    {
        $versions = $messages->pluck('version', 'id')->all();
        $filters = MessageFilters::inInbox($inbox->id)->only(array_keys($versions))->unreadBy($viewer);
        $unread = $this->inboxes->messageHeaders($filters);
        $missed = $messages->intersectByKeys($unread)->filter(self::isReplyTo(?, $viewer));
        $shown = array_intersect_key($versions, $unread->diffKeys($missed)->all());

        $this->inboxes->read([$inbox->id], $shown);

        return $missed->keys()->values()->all();
    }

    /**
     * Whether the message answers one of the viewer.
     */
    private static function isReplyTo(MessageContract $message, Actor $viewer): bool
    {
        $isOfViewer = static fn (MessageContract $quoted): bool => $quoted->actorId === $viewer->actorId();

        return $message->quotedMessage()->filter($isOfViewer)->isDefined();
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
     * What the entries of the page are made with.
     *
     * @param  InboxContract  $inbox
     * @param  ChatEntryPage  $page
     * @param  Collection<string, covariant MessageContract>  $messages
     * @param  string  $viewerId
     * @param  bool  $isAgentAway
     * @param  list<string>  $missedIds  the replies to the viewer that were not on the screen yet
     * @return ChatEntryFactory
     */
    private function factoryFor(
        InboxContract $inbox,
        ChatEntryPage $page,
        Collection $messages,
        string $viewerId,
        bool $isAgentAway,
        array $missedIds = [],
    ): ChatEntryFactory {
        $marks = $page->marks();
        $quotes = $messages->flatMap(static fn (MessageContract $message): array => [...$message->quotedMessage()]);

        $boxes = $this->boxes->boxesOf($marks);
        $talks = $this->talks->talksOf($marks);

        $actorIds = $messages->concat($quotes)->pluck('actorId')
            ->concat($marks->pluck('actor_id'))
            ->concat(array_merge(...array_column($boxes, 'memberIds')))
            ->concat(array_map(static fn (SubagentTalk $talk): string => $talk->subagent->actorId, $talks))
            ->unique()
            ->values()
            ->all();

        $bodies = $messages->map(static fn (MessageContract $message): string => $message->body)->all();
        $talkBodies = array_map(static fn (SubagentTalk $talk): string => $talk->content->text->getOrElse(''), $talks);

        $records = self::recordsOf($marks);

        $madeRecords = $this->links->subjectsOfAll(Message::class, array_keys($messages->all()));
        $authorsByActorId = $this->authorsOf($actorIds);
        $cardsByRecord = $this->cards->cardsOf([...$records, ...array_merge(...array_values($madeRecords))]);
        $cardsByInbox = $this->cardAuthors->inInboxes($cardsByRecord, [$inbox]);
        $numberedTexts = $this->numbers->textsOf([...$bodies, ...$talkBodies]);
        $shownTexts = $this->insertedTexts->textsOf($numberedTexts);
        $isMember = in_array($viewerId, $inbox->memberActorIds(), true);

        return new ChatEntryFactory(
            $authorsByActorId,
            $viewerId,
            $isAgentAway,
            $cardsByInbox[$inbox->id],
            $this->summaries,
            $this->marks,
            $shownTexts,
            $isMember,
            $this->panels,
            $boxes,
            $madeRecords,
            $this->moments->momentsOf($records),
            $talks,
            $missedIds,
        );
    }

    /**
     * The author each actor shows as: an agent by its name and driver's mark, a user by their name, the journal as
     * itself, and who is gone since by the name it had.
     *
     * @param  list<string>  $actorIds
     * @return array<string, ChatAuthorData>
     */
    private function authorsOf(array $actorIds): array
    {
        $authors = [];

        foreach ($this->names->namesOf($actorIds) as $actorId => $name) {
            $authors[$actorId] = self::authorByName($actorId, $name);
        }

        foreach ($this->users->among($actorIds) as $user) {
            $authors[$user->actorId()] = ChatAuthorData::ofUser($user->name());
        }

        foreach ($this->agents->findMany(AgentFilters::forActors($actorIds)) as $agent) {
            $authors[$agent->actorId] = ChatAuthorData::ofAgent($agent->name, $this->drivers->markOf($agent->driver));
        }

        return $authors;
    }

    /**
     * The author an actor shows as by its name alone: the journal as itself, anyone else by the name it had.
     */
    private static function authorByName(string $actorId, string $name): ChatAuthorData
    {
        if (JournalActor::hasId($actorId)) {
            return ChatAuthorData::journal();
        }

        return ChatAuthorData::ofName($name);
    }
}
