<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Data\RecordCardData;
use Domain\Chat\Data\ChatAttachmentData;
use Domain\Chat\Data\ChatAuthorData;
use Domain\Chat\Data\ChatEntryData;
use Domain\Chat\Data\ChatReactionData;
use Domain\Chat\Data\ChatReplyData;
use Domain\Chat\Enums\MessageDelivery;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\MarkRegistry;
use Domain\Chat\Support\MarkSummary;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Resources\MessageReactionResource;
use Domain\Core\Inboxes\Resources\MessageResource;
use Domain\Core\Inboxes\Resources\UploadResource;

/**
 * The authors of a chat's entries by their actor's id, and the viewer, so each entry is made with its author.
 */
final readonly class ChatEntryFactory
{
    /**
     * @param  array<string, ChatAuthorData>  $authorsByActorId
     * @param  string  $viewerId
     * @param  array<string, MessageResource>  $messagesById
     * @param  list<string>  $unreadIds  the messages some member other than the viewer has not read yet
     * @param  list<string>  $repliedIds  the messages another member replied to
     * @param  bool  $isAgentAway  whether the chat's agent is away
     * @param  array<string, list<UploadResource>>  $uploadsByMessage
     * @param  array<string, RecordCardData>  $cardsByRecord  the cards of the records the marks name, by their reference
     * @param  array<string, list<MessageReactionResource>>  $reactionsByMessage
     * @param  MarkSummary  $summaries
     * @param  MarkRegistry  $marks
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
        private MarkSummary $summaries,
        private MarkRegistry $marks,
    ) {}

    /**
     * Makes the chat entry of a message or a mark.
     */
    public function entryOf(MessageResource|ChatMark $record): ChatEntryData
    {
        if ($record instanceof MessageResource) {
            return $this->entryOfMessage($record);
        }

        return $this->entryOfMark($record);
    }

    /**
     * Makes the chat entry of a message.
     */
    private function entryOfMessage(MessageResource $message): ChatEntryData
    {
        $author = $this->authorOf($message->actorId);
        $isByViewer = $this->isViewer($message->actorId);
        $replyTo = $message->repliesToMessageId->flatMap($this->messageOf(...))->map($this->replyOf(...));

        return ChatEntryData::ofMessage(
            $message,
            $author,
            $isByViewer,
            $replyTo,
            $this->deliveryOf($message),
            $this->attachmentsOf($message),
            $this->reactionsOf($message),
        );
    }

    /**
     * How far the message has come to the other members.
     */
    private function deliveryOf(MessageResource $message): MessageDelivery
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

        return $card->map($this->entryOfCard($mark, ?))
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
     * @return Option<MessageResource>
     */
    private function messageOf(string $messageId): Option
    {
        return Option::fromArraysValue($this->messagesById, $messageId);
    }

    /**
     * The reply line of an answered message.
     */
    private function replyOf(MessageResource $replied): ChatReplyData
    {
        $authorName = $this->authorOf($replied->actorId)->name;

        return ChatReplyData::ofMessage($replied->id, $authorName, $replied->body);
    }

    /**
     * The files given with a message.
     *
     * @param  MessageResource  $message
     * @return list<ChatAttachmentData>
     */
    private function attachmentsOf(MessageResource $message): array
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
        $text = $this->summaries->title($mark);
        $icon = $mark->shownIcon();
        $details = $this->summaries->publicDetails($mark);
        $isBoundary = $this->marks->isBoundary($mark);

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
            $isBoundary,
        );
    }

    /**
     * The reactions under a message, one for each emoji given, in the order of the journal's set.
     *
     * @param  MessageResource  $message
     * @return list<ChatReactionData>
     */
    private function reactionsOf(MessageResource $message): array
    {
        $given = Option::fromArraysValue($this->reactionsByMessage, $message->id)->getOrElse([]);
        $reactions = [];

        foreach (Reaction::cases() as $reaction) {
            $givers = array_filter(
                $given,
                static fn (MessageReactionResource $one): bool => $one->reaction === $reaction,
            );

            $isViewers = array_any(
                $givers,
                fn (MessageReactionResource $one): bool => $one->actorId === $this->viewerId,
            );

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
