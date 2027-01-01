<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\DataCollection;
use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Domains\Concerns\HasChronologicalOrder;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Pruning\Attributes\KeepsNewest;
use App\Engine\Pruning\Contracts\Prunable;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\Shell\Models\Process;
use App\Enums\Icon;
use Carbon\CarbonInterface;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\AgentChangeData;
use Domain\Chat\Data\ChatMarkDetailData;
use Domain\Chat\Data\ChatSearchData;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Data\UpdateChatMarkData;
use Domain\Chat\Dto\MarkBinding;
use Domain\Chat\Dto\MarkPreview;
use Domain\Chat\Dto\MarkWrite;
use Domain\Chat\Dto\MarkWriteContext;
use Domain\Chat\Dto\MarkWriter;
use Domain\Chat\Dto\SealedContent;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Events\ChatMarkCreated;
use Domain\Chat\Events\ChatMarkDeleted;
use Domain\Chat\Events\ChatMarkReplyRecorded;
use Domain\Chat\Events\ChatMarkUpdated;
use Domain\Chat\Exceptions\ChatMarkRefused;
use Domain\Chat\Models\Concerns\Api\ChatMarkRelationApi;
use Domain\Chat\Resources\ChatMarkResource;
use Domain\Chat\Support\ToolMarkReader;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Override;

/**
 * A short line about what an actor in a chat is doing, drawn between the chat's messages: the root of the Chat domain.
 *
 * @property string $id
 * @property string $inbox_id
 * @property string $actor_id
 * @property ChatMarkType $type
 * @property ClearableOption<string> $subject
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $icon
 * @property DataCollection<int, ChatMarkDetailData> $details
 * @property ClearableOption<string> $tool_call_id
 * @property ClearableOption<string> $reply_message_id
 * @property ClearableOption<string> $owner
 * @property ClearableOption<string> $mark_key
 * @property int $version
 * @property ClearableOption<string> $run_id
 * @property ClearableOption<string> $occurrence
 * @property ClearableOption<string> $process_id
 * @property ClearableOption<string> $preview
 * @property ClearableOption<string> $snapshot
 * @property bool $is_inline
 * @property ClearableOption<string> $opened_record
 * @property ClearableOption<ChatSearchData> $search
 * @property ClearableOption<AgentChangeData> $agent_change
 * @property ClearableOption<string> $boxed_inbox_id
 * @property ClearableOption<string> $boxed_from
 * @property ClearableOption<string> $work_message_id
 * @property ClearableOption<string> $bulk_id
 * @property-read Inbox $inbox
 * @property-read Process|null $process
 * @property-read Message|null $replyMessage
 * @property-read DriverRunHookCall|null $toolCall
 *
 * @method static \App\Engine\Domains\ModelQuery<static> bulkCards(list<string> $bulkIds)
 * @method static \App\Engine\Domains\ModelQuery<static> cards()
 * @method static \App\Engine\Domains\ModelQuery<static> changedSince(\Carbon\CarbonInterface $time)
 * @method static \App\Engine\Domains\ModelQuery<static> compactionLines(string $inboxId, string $runId)
 * @method static \App\Engine\Domains\ModelQuery<static> firstUpTo(int $limit)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forRecord(\App\Engine\Records\RecordReference $record)
 * @method static \App\Engine\Domains\ModelQuery<static> forRecords(array<array-key, string> $records)
 * @method static \App\Engine\Domains\ModelQuery<static> forToolCall(string $toolCallId)
 * @method static \App\Engine\Domains\ModelQuery<static> inInbox(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> inInboxes(array<array-key, string> $inboxIds)
 * @method static \App\Engine\Domains\ModelQuery<static> lastUpTo(int $limit)
 * @method static \App\Engine\Domains\ModelQuery<static> messageBoxes()
 * @method static \App\Engine\Domains\ModelQuery<static> messageBoxesOf(string|list<string> ...$inboxIds)
 * @method static \App\Engine\Domains\ModelQuery<static> nearestAfter(\App\Engine\Domains\ChronologicalPosition $after, int $limit)
 * @method static \App\Engine\Domains\ModelQuery<static> nearestBefore(\App\Engine\Domains\ChronologicalPosition $before, int $limit)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> onCardsOf(list<string> $bulkIds)
 * @method static \App\Engine\Domains\ModelQuery<static> opening(\App\Engine\Records\RecordReference $record)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> readableBy(\App\Engine\Actors\Contracts\Actor $viewer, \Domain\Core\Inboxes\Contracts\InboxContract $inbox)
 * @method static \App\Engine\Domains\ModelQuery<static> readableInAny(\App\Engine\Actors\Contracts\Actor $viewer, non-empty-list<\Domain\Core\Inboxes\Contracts\InboxContract> $inboxes)
 * @method static \App\Engine\Domains\ModelQuery<static> standingInChat()
 * @method static \App\Engine\Domains\ModelQuery<static> steps()
 * @method static \App\Engine\Domains\ModelQuery<static> summaries()
 * @method static \App\Engine\Domains\ModelQuery<static> withOccurrence(string $occurrence)
 * @method static \App\Engine\Domains\ModelQuery<static> workMessages(list<string> $messageIds)
 * @method static \App\Engine\Domains\ModelQuery<static> writtenAfter(\App\Engine\Domains\ChronologicalPosition $after)
 * @method static \App\Engine\Domains\ModelQuery<static> writtenBefore(\App\Engine\Domains\ChronologicalPosition $before)
 *
 * @mixin \Eloquent
 */
#[Table('chat_marks')]
#[KeepsNewest(self::KEPT)]
final class ChatMark extends RootModel implements Prunable
{
    use BelongsToOneActor;
    use ChatMarkRelationApi {
        assignReplyMessage as private __assignReplyMessage;
    }
    use HasChronologicalOrder;

    /**
     * The key of the setting that holds how many steps in chats are kept.
     */
    public const string KEPT = 'chat.steps_kept';

    /**
     * How many are kept unless a user says otherwise.
     */
    public const int KEPT_DEFAULT = 10_000;

    /**
     * Keeps the order of the marks and messages that are made within one second.
     */
    protected $dateFormat = 'Y-m-d H:i:s.u';

    /**
     * {@inheritDoc}
     */
    protected $attributes = [
        'details' => '[]',
        'version' => 0,
        'preview' => Option::NONE,
        'is_inline' => false,
    ];

    /**
     * The sealed content a mark's dialog opens never leaves the model; a change of the agent, the message a mark was boxed
     * from and the card it stands on are for its own row alone.
     *
     * @var list<string>
     */
    protected $hidden = ['snapshot', 'agent_change', 'boxed_from', 'bulk_id'];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'type' => ChatMarkType::class,
            'subject' => ClearableOption::class,
            'icon' => ClearableOption::class,
            'tool_call_id' => ClearableOption::class,
            'reply_message_id' => ClearableOption::class,
            'details' => DataCollection::asCast(ChatMarkDetailData::class),
            'owner' => ClearableOption::class,
            'mark_key' => ClearableOption::class,
            'version' => 'integer',
            'run_id' => ClearableOption::class,
            'occurrence' => ClearableOption::class,
            'process_id' => ClearableOption::class,
            'preview' => ClearableOption::class,
            'snapshot' => ClearableOption::class,
            'is_inline' => 'boolean',
            'opened_record' => ClearableOption::class,
            'search' => ClearableOption::asCast(ChatSearchData::class),
            'agent_change' => ClearableOption::asCast(AgentChangeData::class),
            'boxed_inbox_id' => ClearableOption::class,
            'boxed_from' => ClearableOption::class,
            'work_message_id' => ClearableOption::class,
            'bulk_id' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Creates the chat mark of the actor in an inbox, showing a tool call when it is given one. A record already shown in
     * that inbox keeps its mark.
     *
     * @param  InboxContract  $inbox
     * @param  MarkWriter  $writer
     * @param  Option<DriverRunHookCall>  $toolCall
     * @param  CreateChatMarkData  $data
     * @return self
     */
    public static function create(
        InboxContract $inbox,
        MarkWriter $writer,
        Option $toolCall,
        CreateChatMarkData $data,
    ): self {
        self::assertWrittenBy($writer, $inbox, $data);

        if ($data->type->is(ChatMarkType::Record)) {
            foreach (self::query()->inInbox($inbox->id)->forRecords([$data->subject])->option() as $shown) {
                return $shown;
            }
        }

        $mark = self::linkedTo($writer->actor, $inbox, $toolCall);

        $mark->fillFromData($data, self::columnValueOf(...));

        return $mark->saveAsNew();
    }

    /**
     * Creates the mark of one occurrence once: the mark written for that occurrence before comes back as it was, and a
     * writer whose run is unknown or stopped is refused.
     *
     * @param  Actor  $actor
     * @param  InboxContract  $inbox
     * @param  MarkWriteContext  $conditions
     * @param  MarkWrite  $write
     * @return self
     */
    public static function recordOnce(
        Actor $actor,
        InboxContract $inbox,
        MarkWriteContext $conditions,
        MarkWrite $write,
    ): self {
        $written = self::query()->withOccurrence($write->occurrence)->option();

        self::assertRecordable($actor, $inbox, $conditions, $write, $written);

        foreach ($written as $found) {
            return $found;
        }

        $mark = self::linkedTo($actor, $inbox);

        $mark->fillFromData($write->data, self::columnValueOf(...));

        $mark->owner = $write->owner;
        $mark->mark_key = $write->key;
        $mark->version = $write->version;
        $mark->run_id = $write->origin->runId;
        $mark->occurrence = $write->occurrence;
        $mark->process_id = $write->processId;
        $mark->preview = $write->preview;
        $mark->snapshot = $write->snapshot;
        $mark->is_inline = $write->isInline;
        $mark->opened_record = $write->openedRecord->map(self::textOf(...));

        return $mark->saveAsNew();
    }

    /**
     * The mark of one message that the agent and other agents write in an inbox of their own.
     * That of a message to several agents stands on the card of that message.
     *
     * @param  Actor  $agent
     * @param  InboxContract  $chat
     * @param  MessageHeader  $first
     * @param  Option<string>  $bulkId  what the messages to the agents have in common; none for a message to one
     * @return self
     */
    public static function createMessageBox(
        Actor $agent,
        InboxContract $chat,
        MessageHeader $first,
        Option $bulkId = new None(),
    ): self {
        $box = self::linkedTo($agent, $chat);

        $box->type = ChatMarkType::AgentMessages;
        $box->boxed_inbox_id = $first->inboxId;
        $box->boxed_from = ChronologicalPosition::at($first->createdAt, $first->id)->toText();
        $box->occurrence = "{$chat->id}/{$box->boxed_from->get()}";

        foreach ($bulkId as $id) {
            return $box->saveOnCard($agent, $chat, $id);
        }

        $box->saveAsNew();

        return $box;
    }

    /**
     * What the agent of the chat and its child agent wrote each other. A message to several agents stands on the card
     * of that message.
     *
     * @param  Actor  $agent
     * @param  InboxContract  $chat
     * @param  string  $workMessageId
     * @param  Option<string>  $bulkId  what the messages to the agents have in common; none for a message to one
     * @return self
     */
    public static function createChildMark(
        Actor $agent,
        InboxContract $chat,
        string $workMessageId,
        Option $bulkId = new None(),
    ): self {
        $mark = self::linkedTo($agent, $chat);

        $mark->type = ChatMarkType::WorkMessage;
        $mark->work_message_id = $workMessageId;

        foreach ($bulkId as $id) {
            return $mark->saveOnCard($agent, $chat, $id);
        }

        return $mark->saveAsNew();
    }

    /**
     * The change of account, model or effort the agent runs on from here on, just above the message it first used it for.
     *
     * @param  Actor  $agent
     * @param  InboxContract  $chat
     * @param  AgentChangeData  $change
     * @param  Option<CarbonInterface>  $messageAt  when that message was written; none for a turn about something else
     * @return self
     */
    public static function createAgentChange(
        Actor $agent,
        InboxContract $chat,
        AgentChangeData $change,
        Option $messageAt = new None(),
    ): self {
        $mark = self::linkedTo($agent, $chat);

        $mark->type = ChatMarkType::AgentChange;
        $mark->subject = $change->text;
        $mark->agent_change = new Some($change);

        $mark->created_at = $messageAt
            ->map(static fn (CarbonInterface $at): Carbon => Carbon::instance($at)->subMicrosecond())
            ->getOrCall(Carbon::now(...));

        return $mark->saveAsNew();
    }

    // ----------[ Mutations ]----------

    /**
     * Gives the mark the detail: a new one at the end, or a new value for one of the same label.
     */
    public function updateWith(UpdateChatMarkData $data): void
    {
        $details = array_column($this->details->toArray(), 'value', 'label');

        $details[$data->label] = $data->value;

        $this->details = DataCollection::of(ChatMarkDetailData::class, ChatMarkDetailData::listOf($details));

        if ($data->search instanceof ChatSearchData) {
            $this->search = $data->search;
        }

        $this->save();

        $this->raise(new ChatMarkUpdated($this->inbox_id, $this->id, $this->isStep()));
    }

    /**
     * Gives the line of a compaction the key, words and icon of another stage of it.
     */
    public function turnInto(string $key, MarkPreview $line): void
    {
        $this->mark_key = new Some($key);
        $this->subject = new Some($line->title);
        $this->icon = new Some($line->icon->value);

        $this->save();

        $this->raise(new ChatMarkUpdated($this->inbox_id, $this->id, $this->isStep()));
    }

    /**
     * Records the message that holds the answer to the question the mark stands for.
     */
    public function assignReplyMessage(MessageHeader $message): void
    {
        $this->__assignReplyMessage($message);

        $this->raise(new ChatMarkReplyRecorded($this->inbox_id, $this->id, $this->isStep()));
    }

    /**
     * Deletes the Working mark; any other mark is refused.
     */
    public function deleteWorkingMark(): void
    {
        $this->assertWorkingMark();

        $this->delete();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new ChatMarkDeleted($this->inbox_id, $this->id));

        return $deleted;
    }

    /**
     * The record the mark gives a place in the chat; none for a mark of anything else.
     *
     * @return Option<RecordReference>
     */
    public function record(): Option
    {
        if ($this->type->isNot(ChatMarkType::Record)) {
            return None::create();
        }

        return $this->subject->map(RecordReference::fromText(...));
    }

    /**
     * The mark's sealed content with what it is bound to; none for a mark that keeps none.
     *
     * @return Option<SealedContent>
     */
    public function sealedContent(): Option
    {
        if (! $this->isKeyed()) {
            return None::create();
        }

        $binding = new MarkBinding(
            $this->owner->get(),
            $this->mark_key->get(),
            $this->version,
            $this->occurrence->get(),
            $this->actor_id,
            $this->run_id->get(),
            $this->inbox_id,
        );

        return new Some(new SealedContent($binding, $this->snapshot));
    }

    // ----------[ Relations ]----------

    /**
     * The inbox of the chat mark.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function inbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class);
    }

    /**
     * The answer message of the chat mark.
     *
     * @return BelongsTo<Message, $this>
     */
    public function replyMessage(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    /**
     * The process of the chat mark.
     *
     * @return BelongsTo<Process, $this>
     */
    public function process(): BelongsTo
    {
        return $this->belongsTo(Process::class);
    }

    /**
     * The tool call the mark shows.
     *
     * @return BelongsTo<DriverRunHookCall, $this>
     */
    public function toolCall(): BelongsTo
    {
        return $this->belongsTo(DriverRunHookCall::class, 'tool_call_id');
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the answer to the question the mark stands for is written in its chat already.
     */
    public function holdsReply(): bool
    {
        return $this->reply_message_id->isDefined();
    }

    /**
     * Whether the journal refused the tool call the mark shows.
     */
    public function isRefused(): bool
    {
        return $this->type->is(ChatMarkType::Refused);
    }

    /**
     * Whether the action with the key of the domain wrote the mark.
     */
    public function isOfAction(string $owner, string $key): bool
    {
        return $this->owner->select($owner)->isDefined() && $this->mark_key->select($key)->isDefined();
    }

    /**
     * Whether the mark is that of a message between agents.
     */
    /**
     * Whether the chat wrote it under the key.
     */
    public function isOfKey(string $key): bool
    {
        return $this->isOfAction(ChatDomain::class, $key);
    }

    public function isMessageBox(): bool
    {
        return $this->type->is(ChatMarkType::AgentMessages);
    }

    /**
     * Whether the mark is a step an agent took, such as a command it ran or a task it made.
     */
    public function isStep(): bool
    {
        return $this->type->isOneOf(...ChatMarkType::steps());
    }

    /**
     * Whether the mark gives this record its place in the chat.
     */
    public function showsRecord(string $record): bool
    {
        return $this->type->is(ChatMarkType::Record) && $this->subject->select($record)->isDefined();
    }

    /**
     * Whether the mark is something the agent and its child agent wrote each other.
     */
    public function isWorkMessage(): bool
    {
        return $this->type->is(ChatMarkType::WorkMessage);
    }

    /**
     * Whether the mark is the card of one message to several agents.
     */
    public function isBulkMessage(): bool
    {
        return $this->type->is(ChatMarkType::BulkMessage);
    }

    /**
     * Whether the mark stands on the card of a message to several agents, and not in the chat itself.
     */
    public function standsOnCard(): bool
    {
        return $this->bulk_id->isDefined() && ! $this->isBulkMessage();
    }

    // ----------[ Getters ]----------

    /**
     * The steps of agents. Records, refusals and what agents wrote to each other are kept.
     *
     * @return ModelQuery<self>
     */
    #[Override]
    public function prunable(): ModelQuery
    {
        return self::query()->steps()->newestFirst();
    }

    /**
     * The search kept on the mark, if it has finished.
     *
     * @return Option<ChatSearchData>
     */
    public function foundSearch(): Option
    {
        return $this->search;
    }

    /**
     * The record the line opens; none for a line that opens its dialog.
     *
     * @return Option<RecordReference>
     */
    public function openedRecord(): Option
    {
        return $this->opened_record->map(RecordReference::fromText(...));
    }

    /**
     * The record the line says a child agent filed as its report; none for any other line.
     *
     * @return Option<RecordReference>
     */
    public function reportedRecord(): Option
    {
        return $this->agent_change
            ->flatMap(static fn (AgentChangeData $change): Option => $change->reportedRecord)
            ->map(RecordReference::fromText(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ChatMarkResource
    {
        return ChatMarkResource::from($this);
    }

    /**
     * The inbox of the message this mark shows; only one of a message between agents has one.
     */
    public function boxedInboxId(): string
    {
        return $this->boxed_inbox_id->get();
    }

    /**
     * The message to or from a child agent this mark shows; only a mark of one has it.
     */
    public function workMessageId(): string
    {
        return $this->work_message_id->get();
    }

    /**
     * What the messages to several agents have in common; only their card and the marks on it have it.
     */
    public function bulkId(): string
    {
        return $this->bulk_id->get();
    }

    /**
     * The place of the message between agents that this mark shows.
     */
    public function firstMessagePosition(): ChronologicalPosition
    {
        return ChronologicalPosition::fromText($this->boxed_from->get());
    }

    /**
     * The line the mark shows: what the agent is doing and on what, what the actor did, or that its record is gone.
     */
    public function text(): string
    {
        if ($this->type->is(ChatMarkType::Activity)) {
            return $this->subject->get();
        }

        if ($this->isRefused()) {
            return __('chat.mark.refusal_label');
        }

        foreach ($this->record() as $record) {
            return self::goneTextOf($record);
        }

        $label = $this->type->label();

        return $this->subject->map(static fn (string $subject): string => "{$label} {$subject}")->getOrElse($label);
    }

    /**
     * The name of the tool the mark shows a call of, also of one that was refused; none for any other mark.
     *
     * @return Option<string>
     */
    public function calledTool(): Option
    {
        $isCall = $this->type->isOneOf(ChatMarkType::Using, ChatMarkType::Refused);

        return $this->subject->filter(static fn (): bool => $isCall);
    }

    /**
     * The call of the tool the mark shows, as its run kept it; none for another mark or once the run is cleared away.
     *
     * @param  DriverRunStore  $runs
     * @return Option<DriverRunToolCall>
     */
    public function toolCallIn(DriverRunStore $runs): Option
    {
        $filters = DriverRunFilters::bySubjects(InboxSubject::of($this->inbox_id));

        return $this->tool_call_id->flatMap($runs->toolCallOf($filters, ToolType::cases(), ?));
    }

    /**
     * The icon the mark shows: its own, or else its type's.
     */
    public function shownIcon(): Icon
    {
        return $this->icon->map(Icon::from(...))->getOrElse($this->type->icon());
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses an occurrence another source wrote first, or a new mark its writer may not write.
     *
     * @param  Actor  $actor
     * @param  InboxContract  $inbox
     * @param  Option<self>  $written
     * @param  MarkWriteContext  $conditions
     * @param  MarkWrite  $write
     * @return void
     */
    private static function assertRecordable(
        Actor $actor,
        InboxContract $inbox,
        MarkWriteContext $conditions,
        MarkWrite $write,
        Option $written = new None(),
    ): void {
        foreach ($written as $found) {
            $found->assertSameSource($actor, $inbox, $write);
        }

        if ($written->isEmpty()) {
            self::assertWritable($conditions, $write);
        }
    }

    /**
     * Refuses a mark of an unknown run, and, for any line but a step of the run itself, from a run somebody requested to
     * stop.
     */
    private static function assertWritable(MarkWriteContext $conditions, MarkWrite $write): void
    {
        $isRunRefused = ! $conditions->isRunKnown || ($write->needsUnstoppedRun() && ! $conditions->isRunUnstopped);

        if ($isRunRefused) {
            throw ChatMarkRefused::runEnded();
        }
    }

    /**
     * Refuses a second mark for an occurrence that another source, actor or chat wrote first.
     */
    private function assertSameSource(Actor $actor, InboxContract $inbox, MarkWrite $write): void
    {
        if (! $this->isSameSource($actor, $inbox, $write)) {
            throw ChatMarkRefused::occurrenceTaken();
        }
    }

    /**
     * Refuses any mark but a Working mark.
     */
    private function assertWorkingMark(): void
    {
        if ($this->type->isNot(ChatMarkType::Working)) {
            throw ChatMarkRefused::notWrittenByCaller();
        }
    }

    /**
     * Refuses marks an agent may not write and Working marks from a run that works in another chat.
     */
    private static function assertWrittenBy(MarkWriter $writer, InboxContract $inbox, CreateChatMarkData $data): void
    {
        if ($data->needsJournalWriter() && $writer->isAgent()) {
            throw ChatMarkRefused::systemType();
        }

        if ($data->type->isNot(ChatMarkType::Working)) {
            return;
        }

        $chatSubject = InboxSubject::of($inbox->id);

        $isWrongChat = $writer->runSubject
            ->filterNot(static fn (string $subject): bool => $subject === $chatSubject)
            ->isDefined();

        if ($isWrongChat) {
            throw ChatMarkRefused::wrongChat();
        }
    }

    // ----------[ Internals ]----------

    /**
     * Saves the new mark and announces it.
     */
    private function saveAsNew(): self
    {
        $this->save();

        $this->raise(new ChatMarkCreated($this->inbox_id, $this->id, $this->isStep()));

        return $this;
    }

    /**
     * Saves the new mark on the card of the message to several agents, which the first of them puts in the chat. The
     * chat itself changes only by its card.
     */
    private function saveOnCard(Actor $agent, InboxContract $chat, string $bulkId): self
    {
        if (self::query()->bulkCards([$bulkId])->doesntExist()) {
            $card = self::linkedTo($agent, $chat);

            $card->type = ChatMarkType::BulkMessage;
            $card->bulk_id = $bulkId;
            $card->occurrence = "bulk/{$bulkId}";

            $card->saveAsNew();
        }

        $this->bulk_id = $bulkId;

        $this->save();

        return $this;
    }

    /**
     * Whether an action of a run wrote the mark, so it can hold sealed content.
     */
    private function isKeyed(): bool
    {
        return $this->mark_key->isDefined()
            && $this->owner->isDefined()
            && $this->occurrence->isDefined()
            && $this->run_id->isDefined();
    }

    /**
     * Whether the same action of the same actor wrote this mark in this chat.
     */
    private function isSameSource(Actor $actor, InboxContract $inbox, MarkWrite $write): bool
    {
        return $this->isOfAction($write->owner, $write->key)
            && $this->actor_id === $actor->actorId()
            && $this->inbox_id === $inbox->id;
    }

    /**
     * A new mark of the actor in the inbox, with the tool call it shows when one is given, not saved yet.
     *
     * @param  Actor  $actor
     * @param  InboxContract  $inbox
     * @param  Option<DriverRunHookCall>  $toolCall
     * @return self
     */
    private static function linkedTo(Actor $actor, InboxContract $inbox, Option $toolCall = new None()): self
    {
        $mark = new self();

        $mark->setInbox($inbox);
        $mark->setActor($actor);
        $mark->setToolCall($toolCall);

        return $mark;
    }

    /**
     * The value its column holds for a given one: an icon by its name, and the details as a list.
     */
    private static function columnValueOf(mixed $value): mixed
    {
        return match (true) {
            $value instanceof Icon => $value->value,
            is_array($value) => ChatMarkDetailData::listOf($value),
            default => $value,
        };
    }

    /**
     * The reference as its column holds it.
     */
    private static function textOf(RecordReference $record): string
    {
        return $record->toText();
    }

    /**
     * The line of a record that is gone: a command is cleared away with age, any other record was deleted by someone.
     */
    private static function goneTextOf(RecordReference $record): string
    {
        if ($record->isOf(Process::class)) {
            return __('chat.mark.process_gone');
        }

        return __('chat.mark.text', ['type' => str_replace('_', ' ', $record->type)]);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the marks to the steps of agents.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function steps(Builder $query): void
    {
        $query->whereIn('type', ChatMarkType::steps());
    }

    /**
     * Orders the marks newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('id');
    }

    /**
     * Limits the marks to those that show a record as its card.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function cards(Builder $query): void
    {
        $query->where('type', ChatMarkType::Record);
    }

    /**
     * The marks that give the record its place in a chat.
     *
     * @param  Builder<self>  $query
     * @param  RecordReference  $record
     */
    #[Scope]
    protected function forRecord(Builder $query, RecordReference $record): void
    {
        $query->cards()->where('subject', $record->toText());
    }

    /**
     * The lines that open the record.
     *
     * @param  Builder<self>  $query
     * @param  RecordReference  $record
     */
    #[Scope]
    protected function opening(Builder $query, RecordReference $record): void
    {
        $query->where('opened_record', $record->toText());
    }

    /**
     * The marks that show one of the records.
     *
     * @param  Builder<self>  $query
     * @param  array<array-key, string>  $records
     */
    #[Scope]
    protected function forRecords(Builder $query, array $records): void
    {
        $query->cards()->whereIn('subject', $records);
    }

    /**
     * The mark of one tool call.
     *
     * @param  Builder<self>  $query
     * @param  string  $toolCallId
     */
    #[Scope]
    protected function forToolCall(Builder $query, string $toolCallId): void
    {
        $query->where('tool_call_id', $toolCallId);
    }

    /**
     * The marks whose line may differ from how it stood at the time: changed since, or drawn from other records.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $time
     */
    #[Scope]
    protected function changedSince(Builder $query, CarbonInterface $time): void
    {
        $query->where(static fn (Builder $changed): Builder => $changed
            ->where('updated_at', '>=', $time)
            ->orWhereIn('type', ChatMarkType::recordTypes()));
    }

    /**
     * The lines of compactions of the run in the chat, the newest first.
     *
     * @param  Builder<ChatMark>  $query
     * @param  string  $inboxId
     * @param  string  $runId
     */
    #[Scope]
    protected function compactionLines(Builder $query, string $inboxId, string $runId): void
    {
        $query->where('inbox_id', $inboxId)
            ->where('run_id', $runId)
            ->where('owner', ChatDomain::class)
            ->whereIn('mark_key', ToolMarkReader::BOUNDARIES)
            ->orderByDesc('created_at');
    }

    /**
     * The mark of one occurrence, such as one start of a session.
     *
     * @param  Builder<self>  $query
     * @param  string  $occurrence
     */
    #[Scope]
    protected function withOccurrence(Builder $query, string $occurrence): void
    {
        $query->where('occurrence', $occurrence);
    }

    /**
     * The columns a chat's list shows of each mark, without the sealed content its dialog opens.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function summaries(Builder $query): void
    {
        $query->select([
            'id',
            'inbox_id',
            'actor_id',
            'type',
            'subject',
            'icon',
            'details',
            'tool_call_id',
            'reply_message_id',
            'owner',
            'mark_key',
            'version',
            'run_id',
            'occurrence',
            'process_id',
            'preview',
            'is_inline',
            'opened_record',
            'search',
            'agent_change',
            'boxed_inbox_id',
            'boxed_from',
            'work_message_id',
            'bulk_id',
            'created_at',
            'updated_at',
        ]);
    }

    /**
     * Limits the query to the marks of what agents write to each other in these inboxes.
     *
     * @param  Builder<self>  $query
     * @param  string|list<string>  ...$inboxIds
     */
    #[Scope]
    protected function messageBoxesOf(Builder $query, string|array ...$inboxIds): void
    {
        $query->messageBoxes()->whereIn('boxed_inbox_id', Arr::flatten($inboxIds));
    }

    /**
     * Limits the query to the marks of what agents write to each other.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function messageBoxes(Builder $query): void
    {
        $query->where('type', ChatMarkType::AgentMessages);
    }

    /**
     * Limits the query to the cards of these messages to several agents.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $bulkIds
     */
    #[Scope]
    protected function bulkCards(Builder $query, array $bulkIds): void
    {
        $query->where('type', ChatMarkType::BulkMessage)->whereIn('bulk_id', $bulkIds);
    }

    /**
     * Limits the query to the marks on the cards of these messages to several agents, card by card and the first
     * written first.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $bulkIds
     */
    #[Scope]
    protected function onCardsOf(Builder $query, array $bulkIds): void
    {
        $query->whereNot('type', ChatMarkType::BulkMessage)
            ->whereIn('bulk_id', $bulkIds)
            ->oldest('bulk_id')
            ->oldest('id');
    }

    /**
     * Limits the query to the marks that stand in the chat itself, without those on the card of a message to several
     * agents.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function standingInChat(Builder $query): void
    {
        $query->where(static fn (Builder $standing): Builder => $standing
            ->whereNull('bulk_id')
            ->orWhere('type', ChatMarkType::BulkMessage));
    }

    /**
     * The given child agent message marks in the order they were written.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $messageIds
     * @return void
     */
    #[Scope]
    protected function workMessages(Builder $query, array $messageIds): void
    {
        $query->whereIn('work_message_id', $messageIds)->oldest()->oldest('id');
    }

    /**
     * Limits the query to the marks of the inbox.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
     */
    #[Scope]
    protected function inInbox(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId);
    }

    /**
     * Limits the query to the marks of the inboxes.
     *
     * @param  Builder<self>  $query
     * @param  array<array-key, string>  $inboxIds
     */
    #[Scope]
    protected function inInboxes(Builder $query, array $inboxIds): void
    {
        $query->whereIn('inbox_id', $inboxIds);
    }

    /**
     * Keeps the marks of the chats the viewer may read, each chat by its own rule.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $viewer
     * @param  non-empty-list<InboxContract>  $inboxes
     */
    #[Scope]
    protected function readableInAny(Builder $query, Actor $viewer, array $inboxes): void
    {
        $query->where(static function (Builder $any) use ($viewer, $inboxes): void {
            foreach ($inboxes as $inbox) {
                $any->orWhere(static function (Builder $one) use ($viewer, $inbox): void {
                    $one->scopes(['readableBy' => [$viewer, $inbox]]);
                });
            }
        });
    }

    /**
     * Keeps the marks of the chat the viewer may read: all of them for a member, and for anyone else their own and the
     * cards of records.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $viewer
     * @param  InboxContract  $inbox
     */
    #[Scope]
    protected function readableBy(Builder $query, Actor $viewer, InboxContract $inbox): void
    {
        $query->inInbox($inbox->id);

        if (in_array($viewer->actorId(), $inbox->memberActorIds(), true)) {
            return;
        }

        $query->where(static function (Builder $readable) use ($viewer): void {
            $readable->where('actor_id', $viewer->actorId())->orWhere('type', ChatMarkType::Record);
        });
    }
}
