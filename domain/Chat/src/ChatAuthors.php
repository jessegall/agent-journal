<?php

declare(strict_types=1);

namespace Domain\Chat;

use Domain\Chat\Data\ChatAuthorData;
use Domain\Chat\Data\ChatEntryData;
use Domain\Chat\Data\ChatReplyData;
use Domain\Chat\Models\ChatMark;
use Domain\Inboxes\Models\Message;
use PhpOption\Option;

/**
 * The authors of a chat's entries by their actor's id, and the viewer, so each entry is made with its author.
 */
final readonly class ChatAuthors
{
    /**
     * @param  array<string, ChatAuthorData>  $authorsByActorId
     * @param  array<string, Message>  $messagesById
     * @param  list<string>  $unreadIds  the messages some member other than the viewer has not read yet
     */
    public function __construct(
        private array $authorsByActorId,
        private string $viewerId,
        private array $messagesById,
        private array $unreadIds,
    ) {}

    /**
     * Makes the chat entry of a message.
     */
    public function entryOfMessage(Message $message): ChatEntryData
    {
        $author = $this->authorOf($message->actor_id);
        $isOwn = $this->isViewer($message->actor_id);
        $at = $message->created_at->toIso8601String();

        $replyTo = $message->answers_message_id->flatMap($this->messageOf(...))->map($this->replyOf(...));

        $actorId = $message->actor_id;

        $isRead = ! in_array($message->id, $this->unreadIds, true);

        $body = $message->body;

        return ChatEntryData::ofMessage($message->id, $author, $isOwn, $actorId, $body, $at, $replyTo, $isRead);
    }

    /**
     * Makes the chat entry of a mark.
     */
    public function entryOfMark(ChatMark $mark): ChatEntryData
    {
        $author = $this->authorOf($mark->actor_id);
        $isOwn = $this->isViewer($mark->actor_id);
        $at = $mark->created_at->toIso8601String();
        $text = $mark->text();
        $icon = $mark->shownIcon();
        $details = $mark->shownDetails();

        return ChatEntryData::ofMark($mark->id, $author, $isOwn, $mark->actor_id, $text, $at, $icon, $details);
    }

    /**
     * The author an actor shows as; the journal for an actor that is neither an agent nor a user.
     */
    private function authorOf(string $actorId): ChatAuthorData
    {
        $author = Option::fromArraysValue($this->authorsByActorId, $actorId);

        return $author->getOrCall(ChatAuthorData::journal(...));
    }

    /**
     * Whether the actor is the viewer.
     */
    private function isViewer(string $actorId): bool
    {
        return $actorId === $this->viewerId;
    }

    /**
     * The message of the chat with the id; none for one the chat does not show.
     *
     * @return Option<Message>
     */
    private function messageOf(string $messageId): Option
    {
        return Option::fromArraysValue($this->messagesById, $messageId);
    }

    /**
     * The reply line of an answered message.
     */
    private function replyOf(Message $answered): ChatReplyData
    {
        $authorName = $this->authorOf($answered->actor_id)->name;

        return ChatReplyData::ofMessage($answered->id, $authorName, $answered->body);
    }
}
