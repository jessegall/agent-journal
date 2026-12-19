<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Models\User;
use Domain\Chat\Data\ChatAuthorData;
use Domain\Chat\Data\ChatEntryListData;
use Domain\Chat\Entries\Dto\ChatEntryPage;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\ChatAgentReader;
use Domain\Chat\Support\MarkRegistry;
use Domain\Chat\Support\MarkSummary;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\Agents;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\Inboxes;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Support\Collection;

/**
 * Makes the entries of a page of a chat as the viewer sees them, reading what belongs to that page alone: its authors, the
 * messages it answers, files, reactions, readers and cards.
 */
final readonly class ChatEntryReader
{
    public function __construct(
        private CurrentActor $current,
        private Agents $agents,
        private RecordCardRegistry $cards,
        private MarkSummary $summaries,
        private DriverRegistry $drivers,
        private ChatAgentReader $chatAgents,
        private Inboxes $inboxes,
        private MarkRegistry $marks,
    ) {}

    /**
     * The entries of the page in their order, which opens its messages for the viewer.
     */
    public function listOf(InboxContract $inbox, ChatEntryPage $page): ChatEntryListData
    {
        $viewer = $this->current->actor();
        $messages = $this->messagesOf($inbox, $page, $viewer);
        $factory = $this->factoryFor($inbox, $page, $messages, $viewer);

        $items = [];

        foreach ($page->records as $record) {
            foreach (self::shownRecordOf($record, $messages) as $shown) {
                $items[] = $factory->entryOf($shown);
            }
        }

        return ChatEntryListData::ofPage($inbox->id, $page, $items);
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
        $shown = MessageFilters::inInbox($inbox->id)
            ->only($page->messageIds())
            ->withQuoteAndFiles()
            ->withReactions()
            ->withDelivery($viewer);

        return $this->inboxes->findMessages($shown);
    }

    /**
     * What the entries of the page are made with.
     *
     * @param  InboxContract  $inbox
     * @param  ChatEntryPage  $page
     * @param  Collection<string, covariant MessageContract>  $messages
     * @param  Actor  $viewer
     * @return ChatEntryFactory
     */
    private function factoryFor(
        InboxContract $inbox,
        ChatEntryPage $page,
        Collection $messages,
        Actor $viewer,
    ): ChatEntryFactory {
        $marks = $page->marks();
        $quotes = $messages->flatMap(static fn (MessageContract $message): array => [...$message->quotedMessage()]);

        $actorIds = $messages->concat($quotes)->pluck('actorId')
            ->concat($marks->pluck('actor_id'))
            ->unique()
            ->values()
            ->all();

        $records = $marks->flatMap(static fn (ChatMark $mark): array => [...$mark->record()])->values()->all();

        $authorsByActorId = $this->authorsOf($actorIds);
        $isAgentAway = $this->chatAgents->awayAgentOf($inbox)->isDefined();

        return new ChatEntryFactory(
            $authorsByActorId,
            $viewer->getKey(),
            $isAgentAway,
            $this->cards->cardsOf($records),
            $this->summaries,
            $this->marks,
        );
    }

    /**
     * The author each actor shows as: an agent by its name and driver's mark, a user by their name.
     *
     * @param  list<string>  $actorIds
     * @return array<string, ChatAuthorData>
     */
    private function authorsOf(array $actorIds): array
    {
        $authors = [];

        foreach (User::query()->findMany($actorIds) as $user) {
            $authors[$user->getKey()] = ChatAuthorData::ofUser($user->name);
        }

        foreach ($this->agents->findMany(AgentFilters::forActors($actorIds)) as $agent) {
            $authors[$agent->actorId] = ChatAuthorData::ofAgent($agent->name, $this->drivers->markOf($agent->driver));
        }

        return $authors;
    }
}
