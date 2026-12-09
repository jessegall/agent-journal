<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Access\AccessConfiguration;
use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentRunningTool;
use App\Http\Data\RunningCommandData;
use App\Http\Navigation\Layout\Data\RecordMenuTargetData;
use App\Inboxes\Models\Inbox;
use App\Messages\Contracts\MessageParticipant;
use App\Messages\Contracts\MessageParticipantSource;
use App\Messages\Contracts\MessageReceiver;
use App\Messages\Contracts\MessageSender;
use App\Messages\Models\Message;
use App\Resolvers\Actors\ActorNameResolver;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\IdList;
use App\Support\MarkdownText;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\ChatCapabilitiesData;
use Domain\Chat\Data\ChatEntryData;
use Domain\Chat\Data\ChatItemsPageData;
use Domain\Chat\Data\ChatSummaryData;
use Domain\Chat\Data\ConversationData;
use Domain\Chat\Data\MessageEntryData;
use Domain\Chat\Data\MessageTargetData;
use Domain\Chat\Data\ParticipantData;
use Domain\Chat\Data\QuestionEntryData;
use Domain\Chat\Dtos\Support\ChatAgent;
use Domain\Chat\Enums\AuthorType;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Enums\DeliveryStatus;
use Domain\Chat\Http\Resolvers\AgentDriversResolver;
use Domain\Chat\Models\Chat;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Resources\ChatMessageResource;
use Domain\Chat\Support\Cards\DockIdentity;
use Domain\Chat\Support\Docking\DockPager;
use Domain\Chat\Support\Wire\EncodedCard;
use Domain\Questions\Models\Question;
use Domain\Questions\Resolvers\QuestionResolver;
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
final readonly class ConversationPager
{
    public function __construct(

        private CurrentActor $actors,
        private DockPager $dock,
        private AccessConfiguration $access,
        private MessageParticipantSource $participants,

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
            'sessionId' => $agent?->sessionDetails->sessionId,
            'viewer' => $viewer->text(),
            'participants' => $participants,
            'canEditParticipants' => $capabilities->canAdd || $capabilities->canRemove,
            'capabilities' => $capabilities,
            'unreadCount' => InboxResolver::one($inboxResource->id)->resolve()->unreadMessageCountOf($reader),
            'runningCommand' => $this->runningCommand($agent),
        ]);
    }

    /**
     * The tool call the agent's chat line names now, the seed the pushed changes follow; none before its first call.
     */
    private function runningCommandOf(ChatAgent $agent): RunningCommandData|Optional
    {
        return Option::fromValue(AgentResolver::one($agent->agentId)->resolve()->runningTool)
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
    public function entriesBefore(string $inboxId, string|null $beforeId = null): ChatItemsPageData
    {
        return $this->entriesOfPage($inboxId, $beforeId, $this->viewerModel());
    }

    public function entriesAfter(string $inboxId, string $afterId): ChatItemsPageData
    {
        $chat = ChatResolver::one($inboxId)->resolve();
        $cursor = $chat->getChatMessage($afterId);

        $pageSize = ChatMessage::PAGE_SIZE + 1;
        $records = $chat->entriesAfter($cursor, $pageSize);

        return ChatItemsPageData::from([
            'entries' => $this->entriesOf($chat, $records->take(ChatMessage::PAGE_SIZE), $this->viewerModel()),
            'hasOlder' => true,
            'hasNewer' => $records->count() > ChatMessage::PAGE_SIZE,
        ]);
    }

    public function entriesAround(string $inboxId, string $anchorId): ChatItemsPageData
    {
        $chat = ChatResolver::one($inboxId)->resolve();
        $anchor = $chat->entryWithSource($anchorId);
        $half = intdiv(ChatMessage::PAGE_SIZE, 2);
        $before = $chat->entriesBefore($anchor, $half + 1);
        $after = $chat->entriesAfter($anchor, $half + 1);
        $window = $before->take($half)->reverse()->values()->push($anchor)->merge($after->take($half));

        return ChatItemsPageData::from([
            'entries' => $this->entriesOf($chat, $window, $this->viewerModel()),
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
        $chat = ChatResolver::one($inboxId)->resolve();
        $records = $chat->entriesOrMessages($entryIds, $messageIds);

        return ChatItemsPageData::from([
            'entries' => $this->entriesOf($chat, $records, $this->viewerModel()),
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
        $chat = ChatResolver::one($inboxId)->resolve();
        $pageSize = ChatMessage::PAGE_SIZE + 1;
        $records = $chat->entriesBeforeId($beforeId, $pageSize);

        $shown = $records->take(ChatMessage::PAGE_SIZE)->reverse()->values();

        return ChatItemsPageData::from([
            'entries' => $this->entriesOf($chat, $shown, $reader),
            'hasOlder' => $records->count() > ChatMessage::PAGE_SIZE,
        ]);
    }

    /**
     * The chats the viewer is attached to, as the chat selector lists them, each with its unread count.
     *
     * @param  Collection<int, Chat>  $chats
     * @return list<ChatSummaryData>
     */
    public function summariesOf(Collection $chats): array
    {
        $inboxIds = array_values($chats->map(fn (Chat $inbox) => $inbox->id)->all());
        $unread = $this->viewerModel()->unreadCountsIn($inboxIds);

        $summaries = $chats->map(fn (Chat $inbox) => ChatSummaryData::from([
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
    private function entriesOf(Chat $chat, Collection $records, MessageParticipant $reader): array
    {
        $authors = array_values($records->map(fn (ChatMessage $record) => $record->author)->all());
        $names = ActorNameResolver::of($authors)->resolve();

        $sources = $records
            ->filter(fn (ChatMessage $record) => $record->type === ChatMessageType::Event)
            ->mapWithKeys($this->dockIdentityOf(...))
            ->all();

        $events = $this->dock->cardsOf($chat, $sources);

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
            $resource = $record->asResource();
            $author = $resource->author;

            $fields = [
                'id' => $resource->id,
                'type' => $resource->type,
                'groupNumber' => $resource->groupNumber,
                'author' => $author->text(),
                'authorType' => AuthorType::of($author),
                'authorLabel' => $names->nameOf($author),
                'createdAt' => $resource->createdAt,
                ...$this->sourceFieldsOf($record, $viewer, $readByOthers, $questions, $readIds),
            ];

            $event = $events[$resource->id] ?? null;

            if ($this->isEventMessage($resource, $event)) {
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
     * @param  string|list<string>  ...$ids
     * @param  list<string>  $byOthers
     * @param  array<string, ShownQuestion>  $questions
     * @return array<string, MessageEntryData|QuestionEntryData>
     */
    private function sourceFieldsOf(
        ChatMessage $record,
        ActorReference $viewer,
        array $byOthers,
        array $questions,
        array|string ...$ids,
    ): array {
        $flatIds = IdList::flatten($ids);

        if ($record->type === ChatMessageType::Question) {
            return ['question' => $this->questionEntryOf($questions[$record->source_id], $viewer)];
        }

        $message = $record->source;

        if (! $this->isMessage($message)) {
            return [];
        }

        $resource = $message->asResource();

        return ['message' => MessageEntryData::from([
            'id' => $resource->id,
            'number' => $resource->number,
            'body' => $resource->body,
            'bodyHtml' => MarkdownText::messageHtmlOf($resource->body),
            'target' => $this->targetOf($message),
            'isReadByViewer' => in_array($message->id, $flatIds, true),
            'delivery' => DeliveryStatus::of($message, in_array($message->id, $byOthers, true)),
            'deliveryFailure' => $resource->deliveryFailure,
            'driverKey' => $resource->driverKey,
            'attachments' => $message->uploads,
            'contextMenu' => $this->contextMenuOf($record, $message),
        ])];
    }

    /**
     * The message this one answers; none when it answers no message.
     */
    private function targetOf(Message $message): MessageTargetData|Optional
    {
        $target = $message->target;

        if ($target === null) {
            return Optional::create();
        }

        $resource = $target->asResource();

        return new MessageTargetData($resource->id, $resource->number);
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

        foreach (QuestionResolver::collection($ids)->resolve() as $question) {
            $questions[$question->id] = $question->shown;
        }

        return $questions;
    }

    /**
     * The inbox the rows of one chat page belong to, or none for an empty page.
     *
     * @param  Collection<int, ChatMessage>  $records
     * @return Option<Inbox>
     */
    private function inboxOfRecords(Collection $records): Option
    {
        $first = Option::fromValue($records->first());

        return $first->map(static fn (ChatMessage $record) => InboxResolver::one($record->inbox_id)->resolve());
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

        $inbox = $this->inboxOfRecords($records);

        return $inbox->map(static fn (Inbox $held) => $held->messageIdsReadBy($reader, $messageIds))->getOrElse([]);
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

        $inbox = $this->inboxOfRecords($records);
        $readIds = $inbox->map(static fn (Inbox $held) => $held->messageIdsReadByOthersThan($reader, $messageIds));

        $repliedIds = $inbox->map(
            static fn (Inbox $held) => $held->messageIdsRepliedToByOthersThan($reader, $messageIds),
        );

        $read = $readIds->getOrElse([]);
        $replied = $repliedIds->getOrElse([]);

        return array_values(array_unique([...$read, ...$replied]));
    }

    /**
     * Any chat's members may be managed by a viewer holding the permission, and any member may hand its place over or
     * leave; the number of members and the title decide nothing.
     */
    private function capabilitiesOf(ActorReference $viewer, int $memberCount): ChatCapabilitiesData
    {
        $edits = $this->access->isOwner($viewer);

        return ChatCapabilitiesData::from([
            'canAdd' => $edits,
            'canRemove' => $edits && $memberCount > 1,
            'canTransfer' => true,
            'canLeave' => true,
            'canClose' => $edits,
        ]);
    }

    private function viewerModel(): MessageSender&MessageReceiver
    {
        return $this->participants->reader($this->actors->actor());
    }

    private function runningCommand(ChatAgent|null $agent = null): RunningCommandData|Optional
    {
        if ($agent === null) {
            return Optional::create();
        }

        return $this->runningCommandOf($agent);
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

    /**
     * @return list<ActorReference>
     */
    private function membersOf(Inbox $inbox): array
    {
        return [
            ...$inbox->activeActorsOfType(User::class),
            ...$inbox->activeActorsOfType(Agent::class),
        ];
    }

    /**
     * @param  list<ActorReference>  $members
     * @return list<ParticipantData>
     */
    private function participantsFor(array $members): array
    {
        $names = ActorNameResolver::of($members)->resolve();
        $drivers = AgentDriversResolver::forActors($members)->resolve();

        return array_map(fn (ActorReference $member) => ParticipantData::from([
            'actor' => $member->text(),
            'label' => $names->nameOf($member) ?? $member->text(),
            'driver' => $drivers[$member->text()] ?? null,
        ]), $members);
    }

    /**
     * @phpstan-assert-if-true Message $message
     */
    private function isMessage(mixed $message): bool
    {
        return $message instanceof Message;
    }

    /**
     * @phpstan-assert-if-true !=null $event
     */
    private function isEventMessage(
        ChatMessageResource $resource,
        EncodedCard|null $event = null,
    ): bool {
        return $resource->type === ChatMessageType::Event && $event !== null;
    }
}
