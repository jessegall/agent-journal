<?php

declare(strict_types=1);

namespace Domain\Chat\Models\Concerns;

use App\Deprecated\Support\Data\RecordIdentity;
use App\Messages\Models\Message;
use Domain\Chat\Models\ChatMessage;
use Domain\Questions\Dtos\QuestionNotificationKey;
use Illuminate\Database\Eloquent\Collection;
use PhpOption\Option;

/**
 * A chat's answers about the entries it shows: the entry of a source, the newest one, and pages of them.
 *
 * @deprecated
 */
trait HoldsChatEntries
{
    /**
     * @return Option<ChatMessage>
     */
    public function entryOfSource(RecordIdentity $source): Option
    {
        return Option::fromValue($this->chatMessages()->forSourceKey($source->type, $source->id)->first());
    }

    /**
     * @return Option<ChatMessage>
     */
    public function entryOfMessage(string $messageId): Option
    {
        return Option::fromValue($this->chatMessages()->forSourceKey(Message::linkType(), $messageId)->first());
    }

    /**
     * @return Option<ChatMessage>
     */
    public function entryOfQuestion(string $questionId): Option
    {
        $type = QuestionNotificationKey::target();

        return Option::fromValue($this->chatMessages()->forSourceKey($type, $questionId)->first());
    }

    /**
     * @return Option<ChatMessage>
     */
    public function newestEntry(): Option
    {
        return Option::fromValue($this->chatMessages()->newestInInbox($this->id)->first());
    }

    /**
     * The entry of this id with its source; refused when the chat has none.
     */
    public function entryWithSource(string $id): ChatMessage
    {
        return $this->chatMessages()->with('source')->findOrFail($id);
    }

    /**
     * Up to the limit of entries after the cursor, oldest first, with their sources.
     *
     * @return Collection<int, ChatMessage>
     */
    public function entriesAfter(ChatMessage $cursor, int $limit): Collection
    {
        return $this->chatMessages()->pageAfter($cursor)->with('source')->limit($limit)->get();
    }

    /**
     * Up to the limit of entries before the cursor, newest first, with their sources; the newest when none is named.
     *
     * @return Collection<int, ChatMessage>
     */
    public function entriesBefore(ChatMessage|null $cursor, int $limit): Collection
    {
        return $this->chatMessages()->pageBefore($this->id, $cursor)->with('source')->limit($limit)->get();
    }

    /**
     * Up to the limit of entries before the entry of this id, newest first; the newest when no id is named.
     *
     * @return Collection<int, ChatMessage>
     */
    public function entriesBeforeId(string|null $beforeId, int $limit): Collection
    {
        if ($beforeId === null) {
            return $this->entriesBefore(null, $limit);
        }

        $cursor = $this->getChatMessage($beforeId);

        return $this->entriesBefore($cursor, $limit);
    }

    /**
     * The entries of these ids and the entries showing these messages, with their sources.
     *
     * @param  list<string>  $entryIds
     * @param  list<string>  $messageIds
     * @return Collection<int, ChatMessage>
     */
    public function entriesOrMessages(array $entryIds, array $messageIds): Collection
    {
        $limit = count($entryIds) + count($messageIds);

        return $this->chatMessages()->entriesOrMessages($entryIds, $messageIds)->with('source')->limit($limit)->get();
    }
}
