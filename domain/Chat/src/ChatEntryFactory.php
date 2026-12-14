<?php

declare(strict_types=1);

namespace Domain\Chat;

use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Records\RecordReference;
use App\Http\Data\RecordCardData;
use App\Mcp\ToolLabelReader;
use Domain\Chat\Data\ChatAttachmentData;
use Domain\Chat\Data\ChatAuthorData;
use Domain\Chat\Data\ChatEntryData;
use Domain\Chat\Data\ChatReactionData;
use Domain\Chat\Data\ChatReplyData;
use Domain\Chat\Data\ChatShellSegmentData;
use Domain\Chat\Enums\MessageDelivery;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Models\MessageReaction;
use Domain\Core\Inboxes\Models\Upload;
use PhpOption\Option;

/**
 * The authors of a chat's entries by their actor's id, and the viewer, so each entry is made with its author.
 */
final readonly class ChatEntryFactory
{
    /**
     * @param  array<string, ChatAuthorData>  $authorsByActorId
     * @param  string  $viewerId
     * @param  array<string, Message>  $messagesById
     * @param  list<string>  $unreadIds  the messages some member other than the viewer has not read yet
     * @param  list<string>  $repliedIds  the messages another member replied to
     * @param  bool  $isAgentAway  whether the chat's agent is away
     * @param  array<string, list<Upload>>  $uploadsByMessage
     * @param  array<string, RecordCardData>  $cardsByRecord  the cards of the records the marks name, by their reference
     * @param  array<string, list<MessageReaction>>  $reactionsByMessage
     * @param  array<string, list<ChatShellSegmentData>>  $segmentsByToolCall  the timed segments of the marks' shell calls
     * @param  ToolLabelReader  $labels
     */
    public function __construct(
        private array $authorsByActorId,
        private string $viewerId,
        private array $messagesById,
        private array $unreadIds,
        private array $repliedIds,
        private bool $isAgentAway,
        private array $uploadsByMessage,
        private array $cardsByRecord,
        private array $reactionsByMessage,
        private array $segmentsByToolCall,
        private ToolLabelReader $labels,
    ) {}

    /**
     * Makes the chat entry of a message or a mark.
     */
    public function entryOf(Message|ChatMark $record): ChatEntryData
    {
        if ($record instanceof Message) {
            return $this->entryOfMessage($record);
        }

        return $this->entryOfMark($record);
    }

    /**
     * Makes the chat entry of a message.
     */
    private function entryOfMessage(Message $message): ChatEntryData
    {
        $author = $this->authorOf($message->actor_id);
        $isByViewer = $this->isViewer($message->actor_id);
        $replyTo = $message->replies_to_message_id->flatMap($this->messageOf(...))->map($this->replyOf(...));
        $delivery = $this->deliveryOf($message);
        $attachments = $this->attachmentsOf($message);
        $reactions = $this->reactionsOf($message);

        return ChatEntryData::ofMessage(
            $message,
            $author,
            $isByViewer,
            $replyTo,
            $delivery,
            $attachments,
            $reactions,
        );
    }

    /**
     * How far the message has come to the other members.
     */
    private function deliveryOf(Message $message): MessageDelivery
    {
        $isUnread = in_array($message->id, $this->unreadIds, true);

        return match (true) {
            in_array($message->id, $this->repliedIds, true) => MessageDelivery::Replied,
            ! $isUnread => MessageDelivery::Read,
            $this->isAgentAway => MessageDelivery::Waiting,
            default => MessageDelivery::Delivered,
        };
    }

    /**
     * Makes the chat entry of a mark.
     */
    private function entryOfMark(ChatMark $mark): ChatEntryData
    {
        $card = $mark->record()->flatMap($this->cardOf(...));

        return $card->map(fn (RecordCardData $shown): ChatEntryData => $this->entryOfCard($mark, $shown))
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
     * @param  string  $messageId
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
     * @param  Message  $message
     * @return list<ChatAttachmentData>
     */
    private function attachmentsOf(Message $message): array
    {
        $uploads = Option::fromArraysValue($this->uploadsByMessage, $message->id)->getOrElse([]);
        $attachments = ChatAttachmentData::collect($uploads);

        return array_values($attachments);
    }

    /**
     * The chat entry of a record, drawn as its card.
     */
    private function entryOfCard(ChatMark $mark, RecordCardData $card): ChatEntryData
    {
        $author = $this->authorOf($mark->actor_id);
        $at = $mark->created_at->toIso8601String();
        $position = ChronologicalPosition::of($mark)->toText();

        return ChatEntryData::ofCard(
            $mark->id,
            $position,
            $author,
            $mark->actor_id,
            $at,
            $card,
        );
    }

    /**
     * The card of the record; none for one that is gone.
     *
     * @param  RecordReference  $record
     * @return Option<RecordCardData>
     */
    private function cardOf(RecordReference $record): Option
    {
        return Option::fromArraysValue($this->cardsByRecord, $record->toText());
    }

    /**
     * The chat entry of a mark drawn as one quiet line.
     */
    private function entryOfPlainMark(ChatMark $mark): ChatEntryData
    {
        $author = $this->authorOf($mark->actor_id);
        $isByViewer = $this->isViewer($mark->actor_id);
        $at = $mark->created_at->toIso8601String();
        $text = $mark->usedTool()->map($this->labels->labelOf(...))->getOrCall($mark->text(...));
        $icon = $mark->shownIcon();
        $details = $mark->shownDetails();
        $segments = $mark->tool_call_id->flatMap($this->segmentsOf(...))->getOrElse([]);

        $position = ChronologicalPosition::of($mark)->toText();

        return ChatEntryData::ofMark(
            $mark->id,
            $position,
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
     * @param  string  $toolCallId
     * @return Option<list<ChatShellSegmentData>>
     */
    private function segmentsOf(string $toolCallId): Option
    {
        return Option::fromArraysValue($this->segmentsByToolCall, $toolCallId);
    }

    /**
     * The reactions under a message, one for each emoji given, in the order of the journal's set.
     *
     * @param  Message  $message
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
