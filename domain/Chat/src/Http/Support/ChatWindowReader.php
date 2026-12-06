<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Actors\Contracts\ActorBatchLabelProvider;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentRunningTool;
use App\Http\Data\RunningCommandData;
use App\Http\Navigation\Layout\Data\RecordMenuTargetData;
use App\Inboxes\Contracts\InboxEligibility;
use App\Inboxes\Models\Inbox;
use App\Messages\Contracts\MessageParticipant;
use App\Messages\Contracts\MessageParticipantSource;
use App\Messages\Enums\InboxPermission;
use App\Messages\Models\Message;
use App\Resolvers\Agents\AgentRunningToolResolver;
use App\Resolvers\Inboxes\InboxMemberResolver;
use App\Resolvers\Messages\MessageReadEntryResolver;
use App\Resolvers\Messages\MessageResolver;
use App\Support\MarkdownText;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\ChatCapabilitiesData;
use Domain\Chat\Data\ChatEntryData;
use Domain\Chat\Data\ChatItemsPageData;
use Domain\Chat\Data\ChatSummaryData;
use Domain\Chat\Data\ConversationData;
use Domain\Chat\Data\MessageEntryData;
use Domain\Chat\Data\ParticipantData;
use Domain\Chat\Data\QuestionEntryData;
use Domain\Chat\Dtos\Support\ChatAgent;
use Domain\Chat\Enums\AuthorType;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Enums\DeliveryStatus;
use Domain\Chat\Http\Resolvers\AgentDriversResolver;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Resolvers\ChatMessageResolver;
use Domain\Chat\Support\Cards\DockIdentity;
use Domain\Chat\Support\Docking\DockPageReader;
use Domain\Questions\Contracts\QuestionSummaryReader;
use Domain\Questions\Support\ShownQuestion;
use Illuminate\Database\Eloquent\Collection as ModelCollection;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Collection;
use PhpOption\Option;
use Spatie\LaravelData\Optional;

/**
 * What a chat window reads: one chat's members, capabilities and newest entries, a page of older entries, and the
 * chats the viewer is in. Reading changes no read state.
 */
final readonly class ChatWindowReader
{
    public function __construct(
        private CurrentActor $actors,
        private ActorBatchLabelProvider $labels,
        private DockPageReader $dock,
        private InboxEligibility $eligibility,
        private MessageParticipantSource $participants,
        private QuestionSummaryReader $questions,
        #[Resolver]
        private AgentRunningToolResolver $agentRunningToolResolver,
        #[Resolver]
        private MessageResolver $messageResolver,
        #[Resolver]
        private InboxMemberResolver $inboxMemberResolver,
        #[Resolver]
        private ChatMessageResolver $chatMessageResolver,
        #[Resolver]
        private MessageReadEntryResolver $messageReadEntryResolver,
    ) {}

    public function pageFor(ChatAgent|null $agent, Inbox $inbox): ConversationData
    {
        $inboxResource = $inbox->asResource();

        $viewer = $this->actors->actor();

        $members = $this->membersOf($inbox);
        $participants = $this->participantsFor($members);
        $capabilities = $this->capabilitiesOf($viewer, count($members));
        $reader = $this->viewerModel();

        return ConversationData::from([
            'inboxId' => $inboxResource->id,
            'label' => $inboxResource->label,
            'agentId' => $agent?->agentId,
            'sessionId' => $agent?->sessionId,
            'viewer' => $viewer->text(),
            'participants' => $participants,
            'canEditParticipants' => $capabilities->canAdd || $capabilities->canRemove,
            'capabilities' => $capabilities,
            'unreadCount' => $this->messageResolver->countUnreadIn($inboxResource->id, $reader)->resolve(),
            'runningCommand' => $this->runningCommand($agent),
        ]);
    }

    /**
     * The tool call the agent's chat line names now, the seed the pushed changes follow; none before its first call.
     */
    private function runningCommandOf(ChatAgent $agent): RunningCommandData|Optional
    {
        return $this->agentRunningToolResolver->shownFor($agent->agentId)->optional()->resolve()
            ->map(function (AgentRunningTool $tool) {
                $toolResource = $tool->asResource();

                $resource = $tool->asResource();

                return RunningCommandData::from([
                    'agentId' => $toolResource->agentId,
                    'line' => $resource->line,
                    'isRunning' => $resource->isRunning,
                    'changedAt' => $tool->changed_at_text,
                ]);
            })
            ->getOrElse(Optional::create());
    }

    /**
     * Up to a page of entries before the entry named, oldest first; the newest page when none is named.
     */
    public function entriesBefore(string $inboxId, string|null $beforeId): ChatItemsPageData
    {
        return $this->entriesOfPage($inboxId, $beforeId, $this->viewerModel());
    }

    public function entriesAfter(string $inboxId, string $afterId): ChatItemsPageData
    {
        $cursor = $this->chatMessageResolver->inInboxWithId($inboxId, $afterId)->one()->resolve();

        $pageSize = ChatMessage::PAGE_SIZE + 1;
        $records = $this->chatMessageResolver->pageAfterWithSource($cursor, $pageSize)->many()->resolve();

        return ChatItemsPageData::from([
            'entries' => $this->entriesOf($records->take(ChatMessage::PAGE_SIZE), $this->viewerModel()),
            'hasOlder' => true,
            'hasNewer' => $records->count() > ChatMessage::PAGE_SIZE,
        ]);
    }

    public function entriesAround(string $inboxId, string $anchorId): ChatItemsPageData
    {
        $anchor = $this->chatMessageResolver->inInboxWithIdAndSource($inboxId, $anchorId)->one()->resolve();
        $half = intdiv(ChatMessage::PAGE_SIZE, 2);
        $before = $this->chatMessageResolver->pageBeforeWithSource($inboxId, $anchor, $half + 1)->many()->resolve();
        $after = $this->chatMessageResolver->pageAfterWithSource($anchor, $half + 1)->many()->resolve();
        $window = $before->take($half)->reverse()->values()->push($anchor)->merge($after->take($half));

        return ChatItemsPageData::from([
            'entries' => $this->entriesOf($window, $this->viewerModel()),
            'hasOlder' => $before->count() > $half,
            'hasNewer' => $after->count() > $half,
        ]);
    }

    /**
     * @param  list<string>  $entryIds
     * @param  list<string>  $messageIds
     */
    public function reviewEntries(string $inboxId, array $entryIds, array $messageIds): ChatItemsPageData
    {
        $records = $this->chatMessageResolver->entriesOrMessagesIn($inboxId, $entryIds, $messageIds)->many()->resolve();

        return ChatItemsPageData::from([
            'entries' => $this->entriesOf($records, $this->viewerModel()),
            'hasOlder' => false,
        ]);
    }

    /**
     * Up to a page of entries before the entry named, as the reader sees them.
     */
    private function entriesOfPage(
        string $inboxId,
        string|null $beforeId,
        MessageParticipant $reader,
    ): ChatItemsPageData {
        $cursor = $this->cursor($beforeId, $inboxId);

        $pageSize = ChatMessage::PAGE_SIZE + 1;
        $records = $this->chatMessageResolver->pageBeforeWithSource($inboxId, $cursor, $pageSize)->many()->resolve();

        $shown = $records->take(ChatMessage::PAGE_SIZE)->reverse()->values();

        return ChatItemsPageData::from([
            'entries' => $this->entriesOf($shown, $reader),
            'hasOlder' => $records->count() > ChatMessage::PAGE_SIZE,
        ]);
    }

    /**
     * The chats the viewer is attached to, as the chat selector lists them, each with its unread count.
     *
     * @param  Collection<int, Inbox>  $chats
     * @return list<ChatSummaryData>
     */
    public function summariesOf(Collection $chats): array
    {
        $inboxIds = array_values($chats->map(fn (Inbox $inbox) => $inbox->id)->all());
        $unread = $this->messageResolver->unreadCountsIn($inboxIds, $this->viewerModel())->resolve();

        $summaries = $chats->map(fn (Inbox $inbox) => ChatSummaryData::from([
            'inboxId' => $inbox->id,
            'label' => $inbox->asResource()->label,
            'unread' => Option::fromArraysValue($unread, $inbox->id)->getOrElse(0),
        ]));

        return array_values($summaries->all());
    }

    /**
     * @param  Collection<int, ChatMessage>  $records
     * @return list<ChatEntryData>
     */
    private function entriesOf(Collection $records, MessageParticipant $reader): array
    {
        $authors = array_values($records->map(fn (ChatMessage $record) => $record->author)->all());
        $names = $this->labels->labelsFor($authors);

        $sources = $records
            ->filter(fn (ChatMessage $record) => $record->type === ChatMessageType::Event)
            ->mapWithKeys($this->dockIdentityOf(...))
            ->all();

        $events = $this->dock->cardsOf($sources);

        $viewer = $this->actors->actor();
        $readIds = $this->readIdsAmong($records, $reader);
        $readByOthers = $this->readByOthersAmong($records, $reader);
        $questions = $this->questionsAmong($records);

        $models = new ModelCollection($records->all());

        $models->load([
            'source' => fn (MorphTo $source) => $source->morphWith([Message::class => ['target', 'uploads']]),
        ]);

        $entries = $records->map(function (
            ChatMessage $record,
        ) use ($names, $events, $viewer, $readIds, $readByOthers, $questions): ChatEntryData {
            $author = $record->author;
            $resource = $record->asResource();

            $fields = [
                'id' => $resource->id,
                'type' => $resource->type,
                'groupNumber' => $resource->groupNumber,
                'author' => $author->text(),
                'authorType' => AuthorType::of($author),
                'authorLabel' => $names->nameOf($author),
                'createdAt' => $resource->createdAt,
                ...$this->sourceFieldsOf($record, $viewer, $readIds, $readByOthers, $questions),
            ];

            $event = $events[$resource->id] ?? null;

            if ($resource->type === ChatMessageType::Event && $event !== null) {
                $fields['event'] = $event;
            }

            return ChatEntryData::from($fields);
        });

        return array_values($entries->all());
    }

    /**
     * The row's source as its card shows it: a message or a reaction by its message, a question by its question; an
     * event carries its card apart.
     *
     * @param  list<string>  $ids
     * @param  list<string>  $byOthers
     * @param  array<string, ShownQuestion>  $questions
     * @return array<string, MessageEntryData|QuestionEntryData>
     */
    private function sourceFieldsOf(
        ChatMessage $record,
        ActorReference $viewer,
        array $ids,
        array $byOthers,
        array $questions,
    ): array {
        if ($record->type === ChatMessageType::Question) {
            return ['question' => $this->questionEntryOf($questions[$record->source_id], $viewer)];
        }

        $message = $record->source;

        if (! $message instanceof Message) {
            return [];
        }

        return ['message' => MessageEntryData::from([
            'id' => $message->id,
            'number' => $message->number,
            'body' => $message->body,
            'bodyHtml' => MarkdownText::messageHtmlOf($message->body),
            'targetMessageId' => $message->target_message_id,
            'targetNumber' => $message->target?->number,
            'isReadByViewer' => in_array($message->id, $ids, true),
            'delivery' => DeliveryStatus::of($message, in_array($message->id, $byOthers, true)),
            'deliveryFailure' => $message->delivery_failure,
            'driverKey' => $message->driver_key,
            'attachments' => $message->uploads,
            'contextMenu' => $this->contextMenuOf($record, $message),
        ])];
    }

    /**
     * The message's context menu, on an ordinary message only: a reaction or another entry has none.
     */
    private function contextMenuOf(ChatMessage $record, Message $message): RecordMenuTargetData|Optional
    {
        if (! $record->isOrdinaryMessage()) {
            return Optional::create();
        }

        return new RecordMenuTargetData(ChatDomain::MESSAGE_MENU, Message::linkType(), $message->id);
    }

    /**
     * A question's card: only its target may answer it, and only while it has no answer.
     */
    private function questionEntryOf(ShownQuestion $question, ActorReference $viewer): QuestionEntryData
    {
        $target = ActorReference::fromStored($question->targetType, $question->targetId);

        return QuestionEntryData::from([
            'id' => $question->id,
            'text' => $question->text,
            'type' => $question->type,
            'options' => $question->options,
            'target' => $target->text(),
            'answer' => $question->answer,
            'canAnswer' => $question->answer === null && $target->isSameAs($viewer),
        ]);
    }

    /**
     * The questions among the rows, by id.
     *
     * @param  Collection<int, ChatMessage>  $records
     * @return array<string, ShownQuestion>
     */
    private function questionsAmong(Collection $records): array
    {
        $sourceIds = $records->where('type', ChatMessageType::Question)->pluck('source_id')->all();
        $ids = array_values(array_map(strval(...), $sourceIds));

        $questions = [];

        foreach ($this->questions->shownByIds($ids) as $question) {
            $questions[$question->id] = $question;
        }

        return $questions;
    }

    /**
     * The messages among the rows the viewer has read.
     *
     * @param  Collection<int, ChatMessage>  $records
     * @return list<string>
     */
    private function readIdsAmong(Collection $records, MessageParticipant $reader): array
    {
        $sourceIds = $records->where('source_type', Message::linkType())->pluck('source_id')->all();
        $messageIds = array_values(array_map(strval(...), $sourceIds));

        return $this->messageReadEntryResolver->messageIdsReadBy($reader, $messageIds)->resolve();
    }

    /**
     * The messages among the rows another member read or answered, which counts as reading.
     *
     * @param  Collection<int, ChatMessage>  $records
     * @return list<string>
     */
    private function readByOthersAmong(Collection $records, MessageParticipant $reader): array
    {
        $sourceIds = $records->where('source_type', Message::linkType())->pluck('source_id')->all();
        $messageIds = array_values(array_map(strval(...), $sourceIds));

        $read = $this->messageReadEntryResolver->messageIdsReadByOthers($reader, $messageIds)->resolve();
        $replied = $this->messageResolver->idsRepliedToByOthers($reader, $messageIds)->resolve();

        return array_values(array_unique([...$read, ...$replied]));
    }

    /**
     * Any chat's members may be managed by a viewer holding the permission, and any member may hand its place over or
     * leave; the number of members and the title decide nothing.
     */
    private function capabilitiesOf(ActorReference $viewer, int $memberCount): ChatCapabilitiesData
    {
        $edits = $this->eligibility->holds($viewer, InboxPermission::EditMembers);

        return ChatCapabilitiesData::from([
            'canAdd' => $edits,
            'canRemove' => $edits && $memberCount > 1,
            'canTransfer' => true,
            'canLeave' => true,
            'canClose' => $edits,
        ]);
    }

    private function viewerModel(): MessageParticipant
    {
        return $this->participants->reader($this->actors->actor());
    }

    private function runningCommand(ChatAgent|null $agent): RunningCommandData|Optional
    {
        if ($agent === null) {
            return Optional::create();
        }

        return $this->runningCommandOf($agent);
    }

    private function cursor(string|null $beforeId, string $inboxId): ChatMessage|null
    {
        if ($beforeId === null) {
            return null;
        }

        return $this->chatMessageResolver->inInboxWithId($inboxId, $beforeId)->one()->resolve();
    }

    /**
     * The dock a message was sent from, keyed by the message's id.
     *
     * @return array<string, DockIdentity>
     */
    private function dockIdentityOf(ChatMessage $message): array
    {
        return [$message->id => new DockIdentity($message->source_type, $message->source_id)];
    }

    /** @return list<ActorReference> */
    private function membersOf(Inbox $inbox): array
    {
        return [
            ...$this->inboxMemberResolver->attachedTo([$inbox->id], User::class)->resolve(),
            ...$this->inboxMemberResolver->attachedTo([$inbox->id], Agent::class)->resolve(),
        ];
    }

    /**
     * @param  list<ActorReference>  $members
     * @return list<ParticipantData>
     */
    private function participantsFor(array $members): array
    {
        $names = $this->labels->labelsFor($members);
        $drivers = AgentDriversResolver::forActors($members)->resolve();

        return array_map(fn (ActorReference $member) => ParticipantData::from([
            'actor' => $member->text(),
            'label' => $names->nameOf($member) ?? $member->text(),
            'driver' => $drivers[$member->text()] ?? null,
        ]), $members);
    }
}
