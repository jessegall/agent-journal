<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Chat\Data\AgentChangeData;
use Domain\Chat\Data\AgentMessageData;
use Domain\Chat\Data\ChatAttachmentData;
use Domain\Chat\Data\ChatAuthorData;
use Domain\Chat\Data\ChatEntryData;
use Domain\Chat\Data\ChatMessageRecordData;
use Domain\Chat\Data\ChatReactionData;
use Domain\Chat\Data\ChatReplyData;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Data\RecordMomentData;
use Domain\Chat\Data\SubagentMessageData;
use Domain\Chat\Dto\SubagentTalk;
use Domain\Chat\Entries\Dto\MessageBox;
use Domain\Chat\Enums\MessageDelivery;
use Domain\Chat\Http\Requests\AgentMessagesRequest;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\AgentPlaceBadge;
use Domain\Chat\Support\MarkRegistry;
use Domain\Chat\Support\MarkSummary;
use Domain\Chat\Support\RecordPanelRegistry;
use Domain\Core\Agents\Dto\SubagentMessageContent;
use Domain\Core\Agents\Enums\SubagentMessageType;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Contracts\MessageReactionContract;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * The authors of a chat's entries by their actor's id, and the viewer, so each entry is made with its author.
 */
final readonly class ChatEntryFactory
{
    /**
     * The characters a box shows of a message between agents.
     */
    private const int BOX_CHARACTERS = 280;

    /**
     * @param  array<string, ChatAuthorData>  $authorsByActorId
     * @param  string  $viewerId
     * @param  bool  $isAgentAway  whether the chat's agent is away
     * @param  array<string, RecordCardData>  $cardsByRecord  the cards of the records the marks name, by their reference
     * @param  MarkSummary  $summaries
     * @param  MarkRegistry  $marks
     * @param  array<string, string>  $shownTexts  the text each message shows, by its id
     * @param  bool  $isMember  whether the viewer is in the chat
     * @param  RecordPanelRegistry  $panels
     * @param  array<string, MessageBox>  $boxes  what the boxes of messages between agents hold, by the id of their mark
     * @param  array<string, list<RecordReference>>  $madeRecords  what was made of each message, by its id
     * @param  array<string, RecordMomentData>  $moments  the records their own domain draws, by their reference
     * @param  array<string, SubagentTalk>  $talks  what the agent and its subagents wrote each other, by the id of its mark
     * @param  list<string>  $missedIds  the replies to the viewer that were not on the screen yet
     */
    public function __construct(
        private array $authorsByActorId,
        private string $viewerId,
        private bool $isAgentAway,
        private array $cardsByRecord,
        private MarkSummary $summaries,
        private MarkRegistry $marks,
        private array $shownTexts,
        private bool $isMember,
        private RecordPanelRegistry $panels,
        private array $boxes,
        private array $madeRecords,
        private array $moments,
        private array $talks,
        private array $missedIds,
    ) {}

    /**
     * Makes the chat entry of a message or a mark; none for a mark the viewer may not see.
     *
     * @param  MessageContract|ChatMark  $record
     * @return Option<ChatEntryData>
     */
    public function entryOf(MessageContract|ChatMark $record): Option
    {
        if ($record instanceof MessageContract) {
            return new Some($this->entryOfMessage($record));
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
            $this->shownTexts[$message->id],
            $author,
            $isByViewer,
            $replyTo,
            $this->deliveryOf($message),
            $this->attachmentsOf($message),
            $this->reactionsOf($message),
            $this->recordsOf($message),
            in_array($message->id, $this->missedIds, true),
        );
    }

    /**
     * What was made of the message, each a link that opens it beside the chat; a record that is gone or has no place
     * there is left out.
     *
     * @param  MessageContract  $message
     * @return list<ChatMessageRecordData>
     */
    private function recordsOf(MessageContract $message): array
    {
        $records = [];

        foreach ($this->madeRecords[$message->id] ?? [] as $record) {
            foreach ($this->cardOf($record) as $card) {
                foreach ($this->panels->addressOf($message->inboxId, $record) as $address) {
                    $records[] = ChatMessageRecordData::ofCard($card, $address);
                }
            }
        }

        return $records;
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
     * Makes the chat entry of a mark: the card of its record, or a plain line. Somebody outside the chat sees the cards
     * shared in it alone, so a card that is gone leaves them no line.
     *
     * @param  ChatMark  $mark
     * @return Option<ChatEntryData>
     */
    private function entryOfMark(ChatMark $mark): Option
    {
        if ($mark->isMessageBox()) {
            return Option::fromArraysValue($this->boxes, $mark->id)->map($this->entryOfBox($mark, ?));
        }

        if ($mark->isSubagentMessage()) {
            return Option::fromArraysValue($this->talks, $mark->id)->map($this->entryOfTalk($mark, ?));
        }

        foreach ($mark->agent_change as $change) {
            return Option::when($this->isMember, fn (): ChatEntryData => $this->entryOfChange($mark, $change));
        }

        foreach ($mark->record()->flatMap($this->momentOf(...)) as $moment) {
            return new Some($this->entryOfMoment($mark, $moment));
        }

        $card = $mark->record()->flatMap($this->cardOf(...))->map($this->entryOfCard($mark, ?));

        if (! $this->isMember) {
            return $card;
        }

        return new Some($card->getOrCall(fn (): ChatEntryData => $this->entryOfPlainMark($mark)));
    }

    /**
     * The chat entry of a change of the agent, which stands across the conversation.
     */
    private function entryOfChange(ChatMark $mark, AgentChangeData $change): ChatEntryData
    {
        return ChatEntryData::ofAgentChange(
            $mark->id,
            ChronologicalPosition::of($mark)->toText(),
            $mark->actor_id,
            $this->authorOf($mark->actor_id),
            $mark->created_at->toIso8601String(),
            $change,
        );
    }

    /**
     * The chat entry of a box of messages between agents, which opens them beside the chat.
     */
    private function entryOfBox(ChatMark $mark, MessageBox $box): ChatEntryData
    {
        $newest = $box->newest;
        $recipientIds = array_diff($box->memberIds, [$newest->actorId]);
        $files = array_column($this->attachmentsOf($newest), 'name');
        $recipients = array_values(array_map($this->authorOf(...), $recipientIds));

        return ChatEntryData::ofAgentMessage(
            $mark->id,
            ChronologicalPosition::of($mark)->toText(),
            $newest->actorId,
            $this->authorOf($newest->actorId),
            ChatReplyData::startOf($newest->body, self::BOX_CHARACTERS),
            $newest->createdAt->toIso8601String(),
            route('chats.agent-messages.show', [
                'inbox' => $mark->inbox_id,
                'record' => $newest->inboxId,
                AgentMessagesRequest::OPENED_MESSAGE => $newest->id,
            ]),
            new AgentMessageData(
                $newest->inboxId,
                $recipients,
                $box->previous->map($this->replyOf(...)),
                $box->count,
                $files,
                $box->isLast,
            ),
        );
    }

    /**
     * The chat entry of what the agent and its subagent wrote each other, which opens the subagent beside the chat.
     */
    private function entryOfTalk(ChatMark $mark, SubagentTalk $talk): ChatEntryData
    {
        $content = $talk->content;
        $writerId = $content->isBySubagent ? $talk->subagent->actorId : $mark->actor_id;
        $changedFiles = $content->changedFiles;
        $text = $content->text->getOrElse('');

        return ChatEntryData::ofSubagentMessage(
            $mark->id,
            ChronologicalPosition::of($mark)->toText(),
            $writerId,
            $this->authorOf($writerId),
            $text,
            $this->shownTexts[$mark->id],
            $mark->created_at->toIso8601String(),
            $this->addressOfTalk($mark, $content),
            new SubagentMessageData(
                $content->agentId,
                $talk->subagent->name,
                $this->authorOf($mark->actor_id),
                new Some(AgentPlaceBadge::of($talk->subagent)),
                $content->type,
                $content->isBySubagent,
                $content->title->orElse($talk->subagent->role),
                $this->authorOf($talk->subagent->actorId)->mark,
                Option::when(
                    $changedFiles > 0,
                    static fn (): string => trans_choice('chat.subagent_message.files', $changedFiles),
                ),
                $talk->state,
            ),
            $content->requestsAnswer,
        );
    }

    /**
     * Where the card of what was written leads: the job to the subagent, everything after it to that message in its chat.
     */
    private function addressOfTalk(ChatMark $mark, SubagentMessageContent $content): string
    {
        $parameters = ['inbox' => $mark->inbox_id, 'record' => $content->agentId];

        if ($content->type->is(SubagentMessageType::Job)) {
            return route('chats.subagents.show', $parameters);
        }

        return route('chats.subagents.chat', [...$parameters, AgentMessagesRequest::OPENED_MESSAGE => $mark->id]);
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

        $isByViewer = $this->isViewer($replied->actorId);

        return ChatReplyData::ofMessage($replied->id, $authorName, $replied->body, $isByViewer);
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
            $mark->record()->flatMap($this->panels->addressOf($mark->inbox_id, ?)),
        );
    }

    /**
     * The chat entry of a record its own domain draws.
     */
    private function entryOfMoment(ChatMark $mark, RecordMomentData $moment): ChatEntryData
    {
        return ChatEntryData::ofMoment(
            $mark->id,
            ChronologicalPosition::of($mark)->toText(),
            $this->authorOf($mark->actor_id),
            $mark->actor_id,
            $mark->created_at->toIso8601String(),
            $moment,
            $this->panels->addressOf($mark->inbox_id, RecordReference::fromText($moment->about)),
        );
    }

    /**
     * What the record's own domain draws; none when it draws nothing.
     *
     * @param  RecordReference  $record
     * @return Option<RecordMomentData>
     */
    private function momentOf(RecordReference $record): Option
    {
        return Option::fromArraysValue($this->moments, $record->toText());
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
        $dialogHeight = $this->marks->dialogHeightOf($mark->asResource());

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
            $dialogHeight,
            $mark->is_inline,
            $this->addressOf($mark),
            $this->marks->groupLineOf($mark->asResource()),
            $this->addressOf($mark)->filter(fn (): bool => $this->marks->opensPanel($mark->asResource())),
            $mark->foundSearch(),
        );
    }

    /**
     * The address that opens the record of the mark beside the chat, or the chat it names; none for a mark of no record or one that is gone.
     *
     * @param  ChatMark  $mark
     * @return Option<string>
     */
    private function addressOf(ChatMark $mark): Option
    {
        foreach ($mark->openedRecord()->filter(self::isChat(...)) as $chat) {
            return new Some(route('chats.show', $chat->id));
        }

        return $mark->openedRecord()
            ->filter(fn (RecordReference $record): bool => $this->cardOf($record)->isDefined())
            ->flatMap($this->panels->addressOf($mark->inbox_id, ?));
    }

    /**
     * Whether the record is a chat, which opens in the place of this one.
     */
    private static function isChat(RecordReference $record): bool
    {
        return $record->isOf(Inbox::class);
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
