<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\DriverRegistry;
use App\Models\User;
use Domain\Chat\Data\ChatAuthorData;
use Domain\Chat\Data\ChatEntryListData;
use Domain\Chat\Entries\Dto\ChatEntryPage;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\ChatAgentReader;
use Domain\Chat\Support\MarkRegistry;
use Domain\Chat\Support\MarkSummary;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Resources\MessageReactionResource;
use Domain\Core\Inboxes\Resources\MessageResource;
use Domain\Core\Inboxes\Resources\UploadResource;
use Illuminate\Support\Collection;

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
    ) {}

    /**
     * The entries of the page, in their order.
     */
    public function listOf(InboxResource $inbox, ChatEntryPage $page): ChatEntryListData
    {
        $factory = $this->factoryFor($inbox, $page);
        $items = $page->records->map($factory->entryOf(...))->values()->all();

        return ChatEntryListData::ofPage($inbox->id, $page, $items);
    }

    /**
     * What the entries of the page are made with.
     */
    private function factoryFor(InboxResource $inbox, ChatEntryPage $page): ChatEntryFactory
    {
        $viewer = $this->current->actor();
        $messages = $page->messages();
        $marks = $page->marks();
        $window = $this->inboxes->windowOf($inbox->id, $viewer, $messages->pluck('id')->values()->all());
        $replied = $window->repliedMessages;
        $actorIds = $page->records->concat($replied)->map(self::actorIdOf(...))->unique()->values()->all();
        $records = $marks->flatMap(static fn (ChatMark $mark): array => [...$mark->record()])->values()->all();

        $authorsByActorId = $this->authorsOf($actorIds);
        $messagesById = $replied->keyBy('id')->all();
        $unreadIds = $window->unreadIds;
        $repliedIds = $window->repliedIds;
        $isAgentAway = $this->chatAgents->awayAgentOf($inbox)->isDefined();

        return new ChatEntryFactory(
            $authorsByActorId,
            $viewer->getKey(),
            $messagesById,
            $unreadIds,
            $repliedIds,
            $isAgentAway,
            self::uploadsByMessage($window->uploads),
            $this->cards->cardsOf($records),
            self::reactionsByMessage($window->reactions),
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

        foreach ($this->agents->forActorIds($actorIds) as $agent) {
            $authors[$agent->actorId] = ChatAuthorData::ofAgent($agent->name, $this->drivers->markOf($agent->driver));
        }

        return $authors;
    }

    /**
     * The actor who wrote a message or whose work a mark records.
     */
    private static function actorIdOf(MessageResource|ChatMark $record): string
    {
        if ($record instanceof ChatMark) {
            return $record->actor_id;
        }

        return $record->actorId;
    }

    /**
     * The reactions, by the message each was given to.
     *
     * @param  Collection<int, MessageReactionResource>  $reactions
     * @return array<string, list<MessageReactionResource>>
     */
    private static function reactionsByMessage(Collection $reactions): array
    {
        $reactionsByMessage = [];

        foreach ($reactions as $reaction) {
            $reactionsByMessage[$reaction->messageId][] = $reaction;
        }

        return $reactionsByMessage;
    }

    /**
     * The files, by the message each was given with.
     *
     * @param  Collection<int, UploadResource>  $uploads
     * @return array<string, list<UploadResource>>
     */
    private static function uploadsByMessage(Collection $uploads): array
    {
        $uploadsByMessage = [];

        foreach ($uploads as $upload) {
            foreach ($upload->messageId as $messageId) {
                $uploadsByMessage[$messageId][] = $upload;
            }
        }

        return $uploadsByMessage;
    }
}
