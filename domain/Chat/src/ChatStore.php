<?php

declare(strict_types=1);

namespace Domain\Chat;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\DeleteChatMark\DeleteChatMarkCommand;
use Domain\Chat\Data\ChatActivityData;
use Domain\Chat\Data\ChatEntryData;
use Domain\Chat\Data\ChatTabData;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Resources\ChatMarkResource;
use Domain\Inboxes\InboxesStore;
use Domain\Inboxes\Models\Message;

/**
 * The reads and writes of the Chat domain.
 */
final readonly class ChatStore
{
    /**
     * How a driver run that answers an inbox names its subject, before the inbox's id.
     */
    public const string INBOX_SUBJECT_PREFIX = 'inbox:';

    /**
     * The most tool requests a chat's side panel lists, and the most chats its tabs show.
     */
    private const int ACTIVITY_LIMIT = 50;

    private const int TAB_LIMIT = 12;

    public function __construct(private CommandBus $commands, private InboxesStore $inboxes) {}

    // ----------[ Reads ]----------

    /**
     * The chat of an inbox: its messages and marks in the order they happened, oldest first.
     *
     * @return list<ChatEntryData>
     */
    public function entriesOf(string $inboxId): array
    {
        $inbox = $this->inboxes->findOrFail($inboxId);
        $messages = $this->inboxes->messagesOf($inbox)->map(self::entryOfMessage(...))->all();
        $marks = ChatMark::query()->inInbox($inboxId)->get()->map(self::entryOfMark(...))->all();

        $entries = [
            ...$messages,
            ...$marks,
        ];

        usort($entries, self::earlierFirst(...));

        return $entries;
    }

    /**
     * The tools the agents answering the inbox asked to use, the newest first.
     *
     * @return list<ChatActivityData>
     */
    public function activityOf(string $inboxId): array
    {
        $calls = $this->toolRequestsOf($inboxId);

        return array_map(ChatActivityData::ofToolRequest(...), $calls);
    }

    /**
     * The subagents the agents answering the inbox started, the newest first.
     *
     * @return list<ChatActivityData>
     */
    public function subagentsOf(string $inboxId): array
    {
        $calls = $this->toolRequestsOf($inboxId);
        $keptCalls = array_filter($calls, self::isSubagentCall(...));
        $subagentCalls = array_values($keptCalls);

        return array_map(ChatActivityData::ofToolRequest(...), $subagentCalls);
    }

    /**
     * The chats the actor is in, the newest first, as the chat page's tabs.
     *
     * @return list<ChatTabData>
     */
    public function tabsOf(Actor $actor): array
    {
        $inboxes = $this->inboxes->listQueryWithUnreadCounts($actor)->limit(self::TAB_LIMIT)->get();

        $tabs = $inboxes->map(ChatTabData::ofInbox(...));

        return array_values($tabs->all());
    }

    // ----------[ Writes ]----------

    /**
     * Records the actor as a reader of every message of the chat it has not read.
     */
    public function readChat(Actor $actor, string $inboxId): void
    {
        foreach ($this->inboxes->unreadMessageIdsOf($inboxId, $actor) as $messageId) {
            $this->inboxes->readMessage($actor, $inboxId, $messageId);
        }
    }

    /**
     * Creates a chat mark.
     */
    public function createMark(Actor $actor, CreateChatMarkData $data): ChatMarkResource
    {
        return $this->commands->dispatch(new CreateChatMarkCommand($actor->getKey(), $data));
    }

    /**
     * Deletes the chat mark.
     */
    public function deleteMark(Actor $actor, string $markId): void
    {
        $this->commands->dispatch(new DeleteChatMarkCommand($actor->getKey(), $markId));
    }

    // ----------[ Internals ]----------

    /**
     * Makes a chat entry of a message.
     */
    private static function entryOfMessage(Message $message): ChatEntryData
    {
        $at = $message->created_at->toIso8601String();

        return ChatEntryData::ofMessage($message->id, $message->actor_id, $message->body, $at);
    }

    /**
     * Makes a chat entry of a mark.
     */
    private static function entryOfMark(ChatMark $mark): ChatEntryData
    {
        return $mark->asEntry();
    }

    /**
     * The tools the runs answering the inbox asked to use, the newest first.
     *
     * @return list<DriverRunHookCallResource>
     */
    private function toolRequestsOf(string $inboxId): array
    {
        $subject = self::INBOX_SUBJECT_PREFIX.$inboxId;
        $runs = DriverRun::query()->withSubject($subject)->newestFirst()->limit(self::ACTIVITY_LIMIT)->get();
        $callsOfRuns = $runs->map(self::toolRequestsOfRun(...))->all();
        $calls = array_merge(...$callsOfRuns);

        return array_slice($calls, 0, self::ACTIVITY_LIMIT);
    }

    /**
     * The tools the run asked to use, the newest first.
     *
     * @return list<DriverRunHookCallResource>
     */
    private static function toolRequestsOfRun(DriverRun $run): array
    {
        return $run->toolRequests(self::ACTIVITY_LIMIT);
    }

    /**
     * Whether the call started a subagent.
     */
    private static function isSubagentCall(DriverRunHookCallResource $call): bool
    {
        return $call->toolType === ToolType::Subagent;
    }

    /**
     * Compares two entries by time, then by id, the earlier first.
     */
    private static function earlierFirst(ChatEntryData $one, ChatEntryData $other): int
    {
        return [
            $one->at,
            $one->id,
        ] <=> [
            $other->at,
            $other->id,
        ];
    }
}
