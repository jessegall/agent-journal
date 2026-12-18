<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\DataCollection;
use App\Engine\Domains\Concerns\HasChronologicalOrder;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\Shell\Models\Process;
use App\Enums\Icon;
use Domain\Chat\Data\ChatMarkDetailData;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Data\UpdateChatMarkData;
use Domain\Chat\Dto\MarkBinding;
use Domain\Chat\Dto\MarkWrite;
use Domain\Chat\Dto\MarkWriteContext;
use Domain\Chat\Dto\MarkWriter;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Events\ChatMarkCreated;
use Domain\Chat\Events\ChatMarkDeleted;
use Domain\Chat\Events\ChatMarkReplyRecorded;
use Domain\Chat\Events\ChatMarkUpdated;
use Domain\Chat\Exceptions\ChatMarkRefused;
use Domain\Chat\Models\Concerns\Api\ChatMarkRelationApi;
use Domain\Chat\Resources\ChatMarkResource;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Resources\MessageResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * A short line about what an actor in a chat is doing, drawn between the chat's messages: the root of the Chat domain.
 *
 * @property string $id
 * @property string $inbox_id
 * @property string $actor_id
 * @property ChatMarkType $type
 * @property string $subject
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ClearableOption<string> $icon
 * @property-write string|Option<string> $icon
 * @property DataCollection<int, ChatMarkDetailData> $details
 * @property-read ClearableOption<string> $tool_call_id
 * @property-write string|Option<string> $tool_call_id
 * @property-read ClearableOption<string> $answer_message_id
 * @property-write string|Option<string> $answer_message_id
 * @property-read ClearableOption<string> $owner
 * @property-write string|Option<string> $owner
 * @property-read ClearableOption<string> $mark_key
 * @property-write string|Option<string> $mark_key
 * @property int $version
 * @property-read ClearableOption<string> $run_id
 * @property-write string|Option<string> $run_id
 * @property-read ClearableOption<string> $occurrence
 * @property-write string|Option<string> $occurrence
 * @property-read ClearableOption<string> $process_id
 * @property-write string|Option<string> $process_id
 * @property-read ClearableOption<string> $preview
 * @property-write string|Option<string> $preview
 * @property-read ClearableOption<string> $snapshot
 * @property-write string|Option<string> $snapshot
 * @property-read Message|null $answerMessage
 * @property-read Inbox $inbox
 * @property-read Process|null $process
 * @property-read DriverRunHookCall|null $toolCall
 *
 * @method static \App\Engine\Domains\ModelQuery<static> firstUpTo(int $limit)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forRecord(\App\Engine\Records\RecordReference $record)
 * @method static \App\Engine\Domains\ModelQuery<static> forToolCall(string $toolCallId)
 * @method static \App\Engine\Domains\ModelQuery<static> inInbox(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> lastUpTo(int $limit)
 * @method static \App\Engine\Domains\ModelQuery<static> nearestAfter(\App\Engine\Domains\ChronologicalPosition $after, int $limit)
 * @method static \App\Engine\Domains\ModelQuery<static> nearestBefore(\App\Engine\Domains\ChronologicalPosition $before, int $limit)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> summaries()
 * @method static \App\Engine\Domains\ModelQuery<static> withOccurrence(string $occurrence)
 *
 * @mixin \Eloquent
 */
#[Table('chat_marks')]
final class ChatMark extends RootModel
{
    use BelongsToOneActor;
    use ChatMarkRelationApi;
    use HasChronologicalOrder;

    /**
     * {@inheritDoc}
     */
    protected $attributes = [
        'details' => '[]',
        'version' => 0,
        'preview' => Option::NONE,
    ];

    /**
     * The sealed content a mark's dialog opens never leaves the model.
     *
     * @var list<string>
     */
    protected $hidden = [
        'snapshot',
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'type' => ChatMarkType::class,
            'icon' => ClearableOption::class,
            'tool_call_id' => ClearableOption::class,
            'answer_message_id' => ClearableOption::class,
            'details' => DataCollection::asCast(ChatMarkDetailData::class),
            'owner' => ClearableOption::class,
            'mark_key' => ClearableOption::class,
            'version' => 'integer',
            'run_id' => ClearableOption::class,
            'occurrence' => ClearableOption::class,
            'process_id' => ClearableOption::class,
            'preview' => ClearableOption::class,
            'snapshot' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Creates the chat mark of the actor in an inbox, showing a tool call when it is given one.
     *
     * @param  Actor  $actor
     * @param  InboxResource  $inbox
     * @param  Option<DriverRunHookCall>  $toolCall
     * @param  MarkWriter  $writer
     * @param  CreateChatMarkData  $data
     * @return self
     */
    public static function create(
        Actor $actor,
        InboxResource $inbox,
        MarkWriter $writer,
        Option $toolCall,
        CreateChatMarkData $data,
    ): self {
        self::assertWrittenBy($writer, $inbox, $data);

        $mark = new self();

        $mark->linkTo($actor, $inbox, $toolCall);

        $mark->fillFromData($data, self::columnValueOf(...));

        $mark->save();

        $mark->raise(new ChatMarkCreated($mark->inbox_id, $mark->id));

        return $mark;
    }

    /**
     * Creates the mark of one occurrence once: the mark written for that occurrence before comes back as it was, and a
     * writer whose run is unknown or stopped is refused.
     *
     * @param  Actor  $actor
     * @param  InboxResource  $inbox
     * @param  MarkWriteContext  $conditions
     * @param  MarkWrite  $write
     * @return self
     */
    public static function recordOnce(Actor $actor, InboxResource $inbox, MarkWriteContext $conditions, MarkWrite $write): self
    {
        $written = self::query()->withOccurrence($write->occurrence)->option();

        self::assertRecordable($actor, $inbox, $conditions, $write, $written);

        foreach ($written as $found) {
            return $found;
        }

        $mark = new self();

        $mark->linkTo($actor, $inbox);

        $mark->fillFromData($write->data, self::columnValueOf(...));

        $mark->owner = $write->owner;
        $mark->mark_key = $write->key;
        $mark->version = $write->version;
        $mark->run_id = $write->origin->runId;
        $mark->occurrence = $write->occurrence;
        $mark->process_id = $write->processId;
        $mark->preview = $write->preview;
        $mark->snapshot = $write->snapshot;

        $mark->save();

        $mark->raise(new ChatMarkCreated($mark->inbox_id, $mark->id));

        return $mark;
    }

    // ----------[ Mutations ]----------

    /**
     * Gives the mark the detail: a new one at the end, or a new value for one of the same label.
     */
    public function updateWith(UpdateChatMarkData $data): void
    {
        $this->setDetail($data);

        $this->save();

        $this->raise(new ChatMarkUpdated($this->inbox_id, $this->id));
    }

    /**
     * Records the message that holds the answer to the question the mark stands for.
     */
    public function recordReply(MessageResource $message): void
    {
        $this->setAnswerMessage($message);
        $this->save();
        $this->raise(new ChatMarkReplyRecorded($this->inbox_id, $this->id));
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

        return new Some(RecordReference::fromText($this->subject));
    }

    /**
     * What the mark's sealed content is bound to; none for a mark from before marks kept their source.
     *
     * @return Option<MarkBinding>
     */
    public function binding(): Option
    {
        if (! $this->isKeyed()) {
            return None::create();
        }

        return new Some(new MarkBinding(
            $this->owner->get(),
            $this->mark_key->get(),
            $this->version,
            $this->occurrence->get(),
            $this->actor_id,
            $this->run_id->get(),
            $this->inbox_id,
        ));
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
    public function answerMessage(): BelongsTo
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
        return $this->answer_message_id->isDefined();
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

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ChatMarkResource
    {
        return ChatMarkResource::from($this);
    }

    /**
     * The line the mark shows: what the agent is doing and on what, what the actor did, or that its record is gone.
     */
    public function text(): string
    {
        if ($this->type->is(ChatMarkType::Activity)) {
            return $this->subject;
        }

        if ($this->isRefused()) {
            return __('chat.mark.refusal_label');
        }

        if ($this->type->is(ChatMarkType::Record)) {
            return __('chat.mark.text', ['type' => $this->record()->get()->type]);
        }

        return trim("{$this->type->value} {$this->subject}");
    }

    /**
     * The name of the tool the mark shows the use of; none for a refused call and for any other mark.
     *
     * @return Option<string>
     */
    public function usedTool(): Option
    {
        $isUse = $this->type->is(ChatMarkType::Using);

        return Option::fromValue($this->subject)->filter(static fn (): bool => $isUse);
    }

    /**
     * The details the mark's dialog shows, in the order the mark keeps them.
     *
     * @return list<ChatMarkDetailData>
     */
    public function shownDetails(): array
    {
        return $this->details->items();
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
     * @param  InboxResource  $inbox
     * @param  Option<self>  $written
     * @param  MarkWriteContext  $conditions
     * @param  MarkWrite  $write
     * @return void
     */
    private static function assertRecordable(
        Actor $actor,
        InboxResource $inbox,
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
    private function assertSameSource(Actor $actor, InboxResource $inbox, MarkWrite $write): void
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
     * Refuses a Working mark from a run that works in another chat; the marks the journal writes itself pass.
     */
    private static function assertWrittenBy(MarkWriter $writer, InboxResource $inbox, CreateChatMarkData $data): void
    {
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
     * Whether it is keyed.
     */
    private function isKeyed(): bool
    {
        return $this->mark_key->isDefined()
            && $this->owner->isDefined()
            && $this->occurrence->isDefined()
            && $this->run_id->isDefined();
    }

    /**
     * Whether it is same source.
     */
    private function isSameSource(Actor $actor, InboxResource $inbox, MarkWrite $write): bool
    {
        return $this->isOfAction($write->owner, $write->key)
            && $this->actor_id === $actor->getKey()
            && $this->inbox_id === $inbox->id;
    }

    /**
     * Links the mark to the actor and the inbox, and to the tool call it shows when one is given, without saving.
     *
     * @param  Actor  $actor
     * @param  InboxResource  $inbox
     * @param  Option<DriverRunHookCall>  $toolCall
     * @return void
     */
    private function linkTo(Actor $actor, InboxResource $inbox, Option $toolCall = new None()): void
    {
        $this->setInbox($inbox);
        $this->setActor($actor);
        $this->setToolCall($toolCall);
    }

    /**
     * Gives the mark the detail: a new one at the end, or a new value for one of the same label.
     */
    private function setDetail(UpdateChatMarkData $data): void
    {
        $details = array_column($this->details->toArray(), 'value', 'label');

        $details[$data->label] = $data->value;

        $this->details = DataCollection::of(ChatMarkDetailData::class, ChatMarkDetailData::listOf($details));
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

    // ----------[ Scopes ]----------

    /**
     * The marks that give the record its place in a chat.
     *
     * @param  Builder<self>  $query
     * @param  RecordReference  $record
     */
    #[Scope]
    protected function forRecord(Builder $query, RecordReference $record): void
    {
        $query->where('type', ChatMarkType::Record)->where('subject', $record->toText());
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
            'answer_message_id',
            'owner',
            'mark_key',
            'version',
            'run_id',
            'occurrence',
            'process_id',
            'preview',
            'created_at',
            'updated_at',
        ]);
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
}
