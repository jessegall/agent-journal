<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Http\RecordCards\RecordCardReader;
use App\Mcp\ToolLabelReader;
use App\Models\User;
use Domain\Chat\ChatEntryFactory;
use Domain\Chat\Data\ChatAuthorData;
use Domain\Chat\Data\ChatEntryListData;
use Domain\Chat\Data\ChatShellSegmentData;
use Domain\Chat\Entries\Dtos\ChatEntryPage;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\AwayAgentReader;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Models\MessageReaction;
use Domain\Core\Inboxes\Models\Upload;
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
        private RecordCardReader $cards,
        private ToolLabelReader $labels,
        private DriverRegistry $drivers,
        private ShellSegmentCache $segments,
        private AwayAgentReader $awayAgents,
    ) {}

    /**
     * The entries of the page, in their order.
     */
    public function listOf(Inbox $inbox, ChatEntryPage $page): ChatEntryListData
    {
        $factory = $this->factoryFor($inbox, $page);
        $items = $page->records->map($factory->entryOf(...))->values()->all();

        return ChatEntryListData::ofPage($inbox->id, $page, $items);
    }

    /**
     * What the entries of the page are made with.
     */
    private function factoryFor(Inbox $inbox, ChatEntryPage $page): ChatEntryFactory
    {
        $viewer = $this->current->actor();
        $messages = $page->messages();
        $marks = $page->marks();
        $messageIds = self::idsOf($messages);
        $replied = $inbox->getMessages(self::repliedIdsOf($messages));
        $actorIds = $page->records->concat($replied)->pluck('actor_id')->unique()->values()->all();
        $records = $marks->flatMap(static fn (ChatMark $mark): array => [...$mark->record()])->values()->all();

        $authorsByActorId = $this->authorsOf($actorIds);
        $messagesById = $replied->keyBy('id')->all();
        $unreadIds = self::idsOf($inbox->getMessagesAwaitingReaders($viewer, $messageIds));
        $repliedIds = self::repliedIdsOf($inbox->getReceivedReplies($viewer, $messageIds));
        $isAgentAway = $this->awayAgents->agentOf($inbox)->isDefined();
        $uploadsByMessage = self::uploadsByMessage($inbox->getUploadsOfMessages($messageIds));
        $cardsByRecord = $this->cards->cardsOf($records);
        $reactionsByMessage = self::reactionsByMessage($inbox->getReactionsOfMessages($messageIds));
        $segmentsByToolCall = $this->segmentsOfMarks($marks);

        return new ChatEntryFactory(
            $authorsByActorId,
            $viewer->getKey(),
            $messagesById,
            $unreadIds,
            $repliedIds,
            $isAgentAway,
            $uploadsByMessage,
            $cardsByRecord,
            $reactionsByMessage,
            $segmentsByToolCall,
            $this->labels,
        );
    }

    /**
     * The timed segments of the shell calls the chat's marks show, by tool call.
     *
     * @param  Collection<int, ChatMark>  $marks
     * @return array<string, list<ChatShellSegmentData>>
     */
    private function segmentsOfMarks(Collection $marks): array
    {
        $segments = [];

        foreach ($marks as $mark) {
            foreach ($mark->tool_call_id as $toolCallId) {
                $times = $this->segments->segmentsOf($toolCallId);
                $collected = ChatShellSegmentData::collect($times);

                $segments[$toolCallId] = array_values($collected);
            }
        }

        return $segments;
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
            $authors[$agent->actor_id] = ChatAuthorData::ofAgent($agent->name, $this->drivers->markOf($agent->driver));
        }

        return $authors;
    }

    /**
     * The ids of the messages that messages of the page reply to.
     *
     * @param  Collection<int, Message>  $messages
     * @return list<string>
     */
    private static function repliedIdsOf(Collection $messages): array
    {
        $repliedIds = $messages->flatMap(static fn (Message $message): array => [...$message->replies_to_message_id]);

        return $repliedIds->unique()->values()->all();
    }

    /**
     * The ids of the messages, in their order.
     *
     * @param  Collection<int, Message>  $messages
     * @return list<string>
     */
    private static function idsOf(Collection $messages): array
    {
        return $messages->map(static fn (Message $message): string => $message->id)->values()->all();
    }

    /**
     * The reactions, by the message each was given to.
     *
     * @param  Collection<int, MessageReaction>  $reactions
     * @return array<string, list<MessageReaction>>
     */
    private static function reactionsByMessage(Collection $reactions): array
    {
        $reactionsByMessage = [];

        foreach ($reactions as $reaction) {
            $reactionsByMessage[$reaction->message_id][] = $reaction;
        }

        return $reactionsByMessage;
    }

    /**
     * The files, by the message each was given with.
     *
     * @param  Collection<int, Upload>  $uploads
     * @return array<string, list<Upload>>
     */
    private static function uploadsByMessage(Collection $uploads): array
    {
        $uploadsByMessage = [];

        foreach ($uploads as $upload) {
            foreach ($upload->message_id as $messageId) {
                $uploadsByMessage[$messageId][] = $upload;
            }
        }

        return $uploadsByMessage;
    }
}
