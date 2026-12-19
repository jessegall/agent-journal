<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Chat\Data\ChatAttachmentData;
use Domain\Chat\Data\ChatAuthorData;
use Domain\Chat\Data\ChatEntryData;
use Domain\Chat\Data\ChatReactionData;
use Domain\Chat\Data\ChatReplyData;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Enums\MessageDelivery;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\MarkRegistry;
use Domain\Chat\Support\MarkSummary;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Contracts\MessageReactionContract;
use Domain\Core\Inboxes\Enums\Reaction;

/**
 * The authors of a chat's entries by their actor's id, and the viewer, so each entry is made with its author.
 */
final readonly class ChatEntryFactory
{
    /**
     * @param  array<string, ChatAuthorData>  $authorsByActorId
     * @param  string  $viewerId
     * @param  bool  $isAgentAway  whether the chat's agent is away
     * @param  array<string, RecordCardData>  $cardsByRecord  the cards of the records the marks name, by their reference
     * @param  MarkSummary  $summaries
     * @param  MarkRegistry  $marks
     */
    public function __construct(
        private array $authorsByActorId,
        private string $viewerId,
        private bool $isAgentAway,
        private array $cardsByRecord,
        private MarkSummary $summaries,
        private MarkRegistry $marks,
    ) {}

    /**
     * Makes the chat entry of a message or a mark.
     */
    public function entryOf(MessageContract|ChatMark $record): ChatEntryData
    {
        if ($record instanceof MessageContract) {
            return $this->entryOfMessage($record);
        }

        return $this->entryOfMark($record);
    }

    /**
     * Makes the chat entry of a message.
     */
    private function entryOfMessage(MessageContract $message): ChatEntryData
    {
        $author = $this->authorOf($message->actorId);
        $isByViewer = $this->isViewer($message->actorId);
        $replyTo = $message->quotedMessage()->map($this->replyOf(...));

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
    private function deliveryOf(MessageContract $message): MessageDelivery
    {
        return match (true) {
            $message->hasAnswer() => MessageDelivery::Replied,
            ! $message->awaitsOthers() => MessageDelivery::Read,
            $this->isAgentAway => MessageDelivery::Waiting,
            default => MessageDelivery::Delivered,
        };
    }

    /**
     * Makes the chat entry of a mark.
     */
    private function entryOfMark(ChatMark $mark): ChatEntryData
    {
        return $mark->record()->flatMap($this->cardOf(...))->map($this->entryOfCard($mark, ?))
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
     * The reply line of an answered message.
     */
    private function replyOf(MessageContract $replied): ChatReplyData
    {
        $authorName = $this->authorOf($replied->actorId)->name;

        return ChatReplyData::ofMessage($replied->id, $authorName, $replied->body);
    }

    /**
     * The files given with a message.
     *
     * @param  MessageContract  $message
     * @return list<ChatAttachmentData>
     */
    private function attachmentsOf(MessageContract $message): array
    {
        return ChatAttachmentData::collect($message->attachedUploads())->values()->all();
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
        $text = $this->summaries->title($mark->text(), $mark->usedTool());
        $icon = $mark->shownIcon();
        $details = $this->summaries->publicDetails($mark->asResource());
        $isBoundary = $this->marks->isBoundary($mark->asResource());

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
     * @param  MessageContract  $message
     * @return list<ChatReactionData>
     */
    private function reactionsOf(MessageContract $message): array
    {
        $given = $message->givenReactions()->all();
        $reactions = [];

        foreach (Reaction::cases() as $reaction) {
            $givers = array_filter(
                $given,
                static fn (MessageReactionContract $one): bool => $one->reaction === $reaction,
            );

            $isViewers = array_any(
                $givers,
                fn (MessageReactionContract $one): bool => $one->actorId === $this->viewerId,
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
