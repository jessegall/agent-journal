<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Http\Pages\Contracts\PageResolver;
use App\Models\User;
use Domain\Chat\ChatEntryFactory;
use Domain\Chat\Data\ChatAuthorData;
use Domain\Chat\Data\ChatEntryData;
use Domain\Chat\Data\ChatShellSegmentData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\AgentsStore;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Questions\Models\Question;
use Domain\Questions\QuestionsStore;
use Illuminate\Support\Collection;

/**
 * The messages and marks of the chat the address names, in the order they happened.
 *
 * @implements PageResolver<list<ChatEntryData>>
 */
final readonly class ChatEntriesDataResolver implements PageResolver
{
    public function __construct(
        private ChatRequest $request,
        private CurrentActor $current,
        private InboxesStore $inboxes,
        private AgentsStore $agents,
        private QuestionsStore $questions,
        private DriverRegistry $drivers,
        private ActorResolver $actors,
        private ShellSegmentCache $segments,
    ) {}

    /**
     * The chat's entries as the viewer sees them, oldest first.
     *
     * @return list<ChatEntryData>
     */
    public function resolve(): array
    {
        $inbox = $this->request->record();
        $messageModels = $inbox->messagesNewestFirst();
        $markModels = ChatMark::query()->inInboxOldestFirst($inbox->id)->get();
        $authors = $this->entryFactoryFor($this->current->actor(), $inbox, $messageModels, $markModels);

        return self::entriesInOrder($authors, $messageModels, $markModels);
    }

    /**
     * The entries of the chat's messages and marks, made with their authors, the earlier first.
     *
     * @param  Collection<int, Message>  $messageModels
     * @param  Collection<int, ChatMark>  $markModels
     * @return list<ChatEntryData>
     */
    private static function entriesInOrder(
        ChatEntryFactory $authors,
        Collection $messageModels,
        Collection $markModels,
    ): array {
        $messages = $messageModels->map($authors->entryOfMessage(...))->all();
        $marks = $markModels->map($authors->entryOfMark(...))->all();

        $entries = [
            ...$messages,
            ...$marks,
        ];

        usort($entries, self::previousFirst(...));

        return $entries;
    }

    /**
     * The authors of a chat's messages and marks, as the viewer sees them.
     *
     * @param  Collection<int, Message>  $messages
     * @param  Collection<int, ChatMark>  $marks
     * @return ChatEntryFactory
     */
    private function entryFactoryFor(
        Actor $viewer,
        Inbox $inbox,
        Collection $messages,
        Collection $marks,
    ): ChatEntryFactory {
        $messageActorIds = $messages->pluck('actor_id')->all();
        $markActorIds = $marks->pluck('actor_id')->all();

        $allActorIds = [
            ...$messageActorIds,
            ...$markActorIds,
        ];

        $actorIds = array_values(array_unique($allActorIds));
        $authorsByActorId = $this->authorsOf($actorIds);
        $messagesById = $messages->keyBy('id')->all();
        $unreadIds = $this->messageIdsUnreadByOthers($inbox, $viewer);
        $uploadsByMessage = $inbox->uploadsByMessage();
        $questionsById = $this->questionsOfMarks($marks);
        $reactionsByMessage = $inbox->reactionsByMessage();
        $segmentsByToolCall = $this->segmentsOfMarks($marks);
        $viewerId = $viewer->getKey();

        return new ChatEntryFactory(
            $authorsByActorId,
            $viewerId,
            $messagesById,
            $unreadIds,
            $uploadsByMessage,
            $questionsById,
            $reactionsByMessage,
            $segmentsByToolCall,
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
     * The ids of the chat's messages some member other than the viewer has not read yet.
     *
     * @return list<string>
     */
    private function messageIdsUnreadByOthers(Inbox $inbox, Actor $viewer): array
    {
        $differentIds = array_diff($inbox->memberActorIds(), [$viewer->getKey()]);
        $unreadIds = [];

        foreach ($differentIds as $memberId) {
            $memberUnreadIds = $this->inboxes->unreadMessageIdsOf($inbox->id, $this->actors->actorOf($memberId));
            array_push($unreadIds, ...$memberUnreadIds);
        }

        return array_values(array_unique($unreadIds));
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
     * The questions the chat's question marks stand for, by their id.
     *
     * @param  Collection<int, ChatMark>  $marks
     * @return array<string, Question>
     */
    private function questionsOfMarks(Collection $marks): array
    {
        $questionMarks = $marks->filter(static fn (ChatMark $mark): bool => $mark->type === ChatMarkType::Question);
        $questionIds = $questionMarks->pluck('subject')->values()->all();

        return $this->questions->byIds($questionIds);
    }

    /**
     * Compares two entries by time, then by id, the earlier first.
     */
    private static function previousFirst(ChatEntryData $one, ChatEntryData $different): int
    {
        return [
            $one->at,
            $one->id,
        ] <=> [
            $different->at,
            $different->id,
        ];
    }
}
