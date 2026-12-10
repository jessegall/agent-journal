<?php

declare(strict_types=1);

namespace Domain\Chat;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\DeleteChatMark\DeleteChatMarkCommand;
use Domain\Chat\Data\ChatEntryData;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatEntryType;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Resources\ChatMarkResource;
use Domain\Inboxes\InboxesStore;
use Domain\Inboxes\Models\Message;

/**
 * The way into the Chat domain: its reads and writes, for pages, tools, listeners, states and other domains.
 */
final readonly class ChatStore
{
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

    // ----------[ Writes ]----------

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
        $at = (string) $message->created_at?->toIso8601String();

        return new ChatEntryData($message->id, ChatEntryType::Message, $message->actor_id, $message->body, $at);
    }

    /**
     * Makes a chat entry of a mark.
     */
    private static function entryOfMark(ChatMark $mark): ChatEntryData
    {
        return $mark->asEntry();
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
