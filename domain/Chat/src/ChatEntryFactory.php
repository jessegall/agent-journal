<?php

declare(strict_types=1);

namespace Domain\Chat;

use Domain\Chat\Data\ChatAttachmentData;
use Domain\Chat\Data\ChatAuthorData;
use Domain\Chat\Data\ChatEntryData;
use Domain\Chat\Data\ChatQuestionData;
use Domain\Chat\Data\ChatReactionData;
use Domain\Chat\Data\ChatReplyData;
use Domain\Chat\Data\ChatShellSegmentData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Models\MessageReaction;
use Domain\Core\Inboxes\Models\Upload;
use Domain\Questions\Models\Question;
use PhpOption\Option;

/**
 * The authors of a chat's entries by their actor's id, and the viewer, so each entry is made with its author.
 */
final readonly class ChatEntryFactory
{
    /**
     * @param  array<string, ChatAuthorData>  $authorsByActorId
     * @param  array<string, Message>  $messagesById
     * @param  list<string>  $unreadIds  the messages some member other than the viewer has not read yet
     * @param  array<string, list<Upload>>  $uploadsByMessage
     * @param  array<string, Question>  $questionsById  the questions the chat's question marks name
     * @param  array<string, list<MessageReaction>>  $reactionsByMessage
     * @param  array<string, list<ChatShellSegmentData>>  $segmentsByToolCall  the timed segments of the marks' shell calls
     */
    public function __construct(
        private array $authorsByActorId,
        private string $viewerId,
        private array $messagesById,
        private array $unreadIds,
        private array $uploadsByMessage,
        private array $questionsById,
        private array $reactionsByMessage,
        private array $segmentsByToolCall,
    ) {}

    /**
     * Makes the chat entry of a message.
     */
    public function entryOfMessage(Message $message): ChatEntryData
    {
        $author = $this->authorOf($message->actor_id);
        $isByViewer = $this->isViewer($message->actor_id);
        $replyTo = $message->replies_to_message_id->flatMap($this->messageOf(...))->map($this->replyOf(...));
        $isRead = ! in_array($message->id, $this->unreadIds, true);
        $attachments = $this->attachmentsOf($message);
        $reactions = $this->reactionsOf($message);

        return ChatEntryData::ofMessage(
            $message,
            $author,
            $isByViewer,
            $replyTo,
            $isRead,
            $attachments,
            $reactions,
        );
    }

    /**
     * Makes the chat entry of a mark.
     */
    public function entryOfMark(ChatMark $mark): ChatEntryData
    {
        $question = $this->questionOfMark($mark);

        return $question->map(fn (Question $requested): ChatEntryData => $this->entryOfQuestion($mark, $requested))
            ->getOrCall(fn (): ChatEntryData => $this->entryOfPlainMark($mark));
    }

    /**
     * The author an actor shows as; the journal for an actor that is neither an agent nor a user.
     */
    private function authorOf(string $actorId): ChatAuthorData
    {
        return Option::fromArraysValue($this->authorsByActorId, $actorId)->getOrCall(ChatAuthorData::journal(...));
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
    private function replyOf(Message $replied): ChatReplyData
    {
        $authorName = $this->authorOf($replied->actor_id)->name;

        return ChatReplyData::ofMessage($replied->id, $authorName, $replied->body);
    }

    /**
     * The files given with a message.
     *
     * @return list<ChatAttachmentData>
     */
    private function attachmentsOf(Message $message): array
    {
        $uploads = Option::fromArraysValue($this->uploadsByMessage, $message->id)->getOrElse([]);
        $attachments = ChatAttachmentData::collect($uploads);

        return array_values($attachments);
    }

    /**
     * The chat entry of a question an agent asked, drawn as its card.
     */
    private function entryOfQuestion(ChatMark $mark, Question $question): ChatEntryData
    {
        $author = $this->authorOf($mark->actor_id);
        $at = $mark->created_at->toIso8601String();
        $card = ChatQuestionData::ofQuestion($question, $mark->inbox_id);

        return ChatEntryData::ofQuestion($mark->id, $author, $mark->actor_id, $at, $card);
    }

    /**
     * The question a question mark stands for; none for any other mark.
     *
     * @return Option<Question>
     */
    private function questionOfMark(ChatMark $mark): Option
    {
        $isQuestion = $mark->type === ChatMarkType::Question;

        return Option::fromArraysValue($this->questionsById, $mark->subject)->filter(static fn (): bool => $isQuestion);
    }

    /**
     * The chat entry of a mark drawn as one quiet line.
     */
    private function entryOfPlainMark(ChatMark $mark): ChatEntryData
    {
        $author = $this->authorOf($mark->actor_id);
        $isByViewer = $this->isViewer($mark->actor_id);
        $at = $mark->created_at->toIso8601String();
        $text = $mark->text();
        $icon = $mark->shownIcon();
        $details = $mark->shownDetails();
        $segments = $mark->tool_call_id->flatMap($this->segmentsOf(...))->getOrElse([]);

        return ChatEntryData::ofMark(
            $mark->id,
            $author,
            $isByViewer,
            $mark->actor_id,
            $text,
            $at,
            $icon,
            $details,
            $segments,
        );
    }

    /**
     * The timed segments of a shell call, or none when it has none.
     *
     * @return Option<list<ChatShellSegmentData>>
     */
    private function segmentsOf(string $toolCallId): Option
    {
        return Option::fromArraysValue($this->segmentsByToolCall, $toolCallId);
    }

    /**
     * The reactions under a message, one for each emoji given, in the order of the journal's set.
     *
     * @return list<ChatReactionData>
     */
    private function reactionsOf(Message $message): array
    {
        $given = Option::fromArraysValue($this->reactionsByMessage, $message->id)->getOrElse([]);
        $reactions = [];

        foreach (Reaction::cases() as $reaction) {
            $givers = array_filter($given, static fn (MessageReaction $one): bool => $one->reaction === $reaction);
            $isViewers = array_any($givers, fn (MessageReaction $one): bool => $one->actor_id === $this->viewerId);

            if ($givers !== []) {
                $reactions[] = ChatReactionData::from([
                    'reaction' => $reaction->value,
                    'count' => count($givers),
                    'isViewers' => $isViewers,
                ]);
            }
        }

        return $reactions;
    }
}
