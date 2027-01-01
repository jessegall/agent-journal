<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Models;

use App\Engine\Actors\Models\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Contracts\DriverRunContract;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Data\StoppedReportData;
use Domain\Core\Agents\Events\AgentAssigned;
use Domain\Core\Agents\Events\BriefCompleted;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Models\Concerns\Api\AgentAssignmentRelationApi;
use Domain\Core\Agents\Resources\AgentAssignmentResource;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Override;

/**
 * The receipt of work a parent gave a journal child agent: the original pair, the subject, the digests of the request
 * and the inbox and first message of the brief. It holds no work text and stays after either agent goes.
 *
 * @property string $id
 * @property string $parent_id
 * @property string $parent_actor_id
 * @property string $child_id
 * @property string $child_actor_id
 * @property string $subject
 * @property string $request_digest
 * @property string $input_digest
 * @property string $inbox_id
 * @property string $message_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $received_message_id
 * @property ClearableOption<int> $received_message_number
 * @property ClearableOption<int> $received_message_version
 * @property ClearableOption<string> $provider
 * @property ClearableOption<string> $model
 * @property ClearableOption<string> $effort
 * @property ClearableOption<string> $workspace_mode
 * @property ClearableOption<string> $placement
 * @property ClearableOption<string> $origin_type
 * @property ClearableOption<string> $origin_id
 * @property ClearableOption<int> $origin_holder_revision
 * @property ClearableOption<string> $result_type
 * @property ClearableOption<string> $result_id
 * @property ClearableOption<string> $stopped_run_id
 * @property-read Agent $child
 * @property-read Actor $childActor
 * @property-read Inbox $inbox
 * @property-read Message $message
 * @property-read Collection<int, Message> $messages
 * @property-read int|null $messages_count
 * @property-read Message|null $newestMessage
 * @property-read Agent $parent
 * @property-read Actor $parentActor
 *
 * @method static \App\Engine\Domains\ModelQuery<static> about(\App\Engine\Records\RecordReference $record)
 * @method static \App\Engine\Domains\ModelQuery<static> aboutARecord()
 * @method static \App\Engine\Domains\ModelQuery<static> answeredWithRecord()
 * @method static \App\Engine\Domains\ModelQuery<static> askingForAnswer()
 * @method static \App\Engine\Domains\ModelQuery<static> betweenActors(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> childIds()
 * @method static \App\Engine\Domains\ModelQuery<static> existingForAgents()
 * @method static \App\Engine\Domains\ModelQuery<static> forChildActor(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forChildren(list<string> $childIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forChildrenPossiblyAtWork()
 * @method static \App\Engine\Domains\ModelQuery<static> forInbox(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> forInboxes(list<string> $inboxIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forParentActor(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forRequest(string $requestDigest)
 * @method static \App\Engine\Domains\ModelQuery<static> forUndismissedChildren()
 * @method static \App\Engine\Domains\ModelQuery<static> heldAt(\App\Engine\Records\RecordReference $record, int $holderRevision)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> repliedSince(\Carbon\CarbonInterface $time)
 * @method static \App\Engine\Domains\ModelQuery<static> reported()
 * @method static \App\Engine\Domains\ModelQuery<static> reportedBefore(\Carbon\CarbonInterface $time)
 * @method static \App\Engine\Domains\ModelQuery<static> sampled(int $size)
 * @method static \App\Engine\Domains\ModelQuery<static> withJobStart()
 * @method static \App\Engine\Domains\ModelQuery<static> withoutKeptChildren()
 * @method static \App\Engine\Domains\ModelQuery<static> withoutRecordAnswer()
 * @method static \App\Engine\Domains\ModelQuery<static> withoutReport()
 *
 * @mixin \Eloquent
 */
#[Table('agent_assignments')]
final class AgentAssignment extends RootModel
{
    use AgentAssignmentRelationApi;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'received_message_id' => ClearableOption::class,
            'received_message_number' => ClearableOption::class,
            'received_message_version' => ClearableOption::class,
            'provider' => ClearableOption::class,
            'model' => ClearableOption::class,
            'effort' => ClearableOption::class,
            'workspace_mode' => ClearableOption::class,
            'placement' => ClearableOption::class,
            'origin_type' => ClearableOption::class,
            'origin_id' => ClearableOption::class,
            'origin_holder_revision' => ClearableOption::class,
            'result_type' => ClearableOption::class,
            'result_id' => ClearableOption::class,
            'stopped_run_id' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The receipt of the work the parent gave the child, in the inbox whose first message is the brief.
     */
    public static function create(
        Agent $parent,
        Agent $child,
        InboxContract $inbox,
        MessageHeader $message,
        AssignmentReceiptData $data,
    ): self {
        $assignment = new self();

        $assignment->setParent($parent);
        $assignment->setChild($child);
        $assignment->setInbox($inbox);
        $assignment->setMessage($message);

        $assignment->fillFromData($data);

        $assignment->parent_actor_id = $parent->actor_id;
        $assignment->child_actor_id = $child->actor_id;

        $assignment->save();

        $assignment->raise(new AgentAssigned(
            $child->id,
            $child->actor_id,
            $child->number,
            $parent->actor_id,
            $inbox->id,
            $message->id,
            $message->number,
        ));

        return $assignment;
    }

    // ----------[ Mutations ]----------

    /**
     * Keeps the message as the instruction the child received last, in the version it was given; an older one than that
     * changes nothing.
     */
    public function receive(MessageContract $message): void
    {
        $isOlder = $this->received_message_number
            ->filter(static fn (int $number): bool => $number > $message->number)
            ->isDefined();

        if ($isOlder) {
            return;
        }

        $this->received_message_id = new Some($message->id);
        $this->received_message_number = new Some($message->number);
        $this->received_message_version = new Some($message->version);

        $this->save();
    }

    /**
     * Keeps the record as what the child answered the brief with, which is its whole report unless the stop of that run
     * was reported already; the same one again changes nothing.
     *
     * @param  RecordReference  $record
     * @param  Option<DriverRunContract>  $run  the newest run of the child
     */
    public function answerWith(RecordReference $record, Option $run = new None()): void
    {
        if ($this->result_type->isDefined()) {
            return;
        }

        $this->result_type = new Some($record->type);
        $this->result_id = new Some($record->id);

        $this->save();

        $isStopReported = $run
            ->filter(fn (DriverRunContract $filing): bool => $this->stopped_run_id->isSameAs(new Some($filing->id)))
            ->isDefined();

        if ($isStopReported) {
            return;
        }

        $this->raise(new BriefCompleted(
            $this->child_actor_id,
            $this->parent_actor_id,
            $this->inbox_id,
            $this->message_id,
            $record,
        ));
    }

    /**
     * Notes the run whose stop is reported, so of that report and a record filed at once only one is published.
     */
    public function noteStopReport(StoppedReportData $report): void
    {
        $this->stopped_run_id = new Some($report->runId);

        $this->save();
    }

    // ----------[ Relations ]----------

    /**
     * The agent that gave the work.
     *
     * @return BelongsTo<Agent, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'parent_id');
    }

    /**
     * The agent that does the work.
     *
     * @return BelongsTo<Agent, $this>
     */
    public function child(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'child_id');
    }

    /**
     * The parent actor of the agent assignment.
     *
     * @return BelongsTo<Actor, $this>
     */
    public function parentActor(): BelongsTo
    {
        return $this->belongsTo(Actor::class);
    }

    /**
     * The child actor of the agent assignment.
     *
     * @return BelongsTo<Actor, $this>
     */
    public function childActor(): BelongsTo
    {
        return $this->belongsTo(Actor::class);
    }

    /**
     * The inbox of the agent assignment.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function inbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class);
    }

    /**
     * The message of the agent assignment.
     *
     * @return BelongsTo<Message, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    /**
     * The messages of the inbox the work is done in.
     *
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'inbox_id', 'inbox_id');
    }

    /**
     * The newest message of the inbox the work is done in.
     *
     * @return HasOne<Message, $this>
     */
    public function newestMessage(): HasOne
    {
        return $this->hasOne(Message::class, 'inbox_id', 'inbox_id')->latestOfMany('number');
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the actor is the one who gave the work.
     */
    public function isGivenBy(string $actorId): bool
    {
        return $this->parent_actor_id === $actorId;
    }

    /**
     * Whether a record answered the instruction the child has now, which is the brief.
     */
    public function isAnsweredWithRecord(): bool
    {
        return $this->result_type->isDefined() && $this->instructionId() === $this->message_id;
    }

    /**
     * Whether the work is what the two actors, whichever of them gave it, have in the inbox.
     */
    public function isBetween(string $inboxId, string $firstActorId, string $secondActorId): bool
    {
        $strangerIds = array_diff([$this->parent_actor_id, $this->child_actor_id], [$firstActorId, $secondActorId]);

        return $this->inbox_id === $inboxId && $strangerIds === [];
    }

    /**
     * Whether the child's newest message asks its parent something and waits for the answer.
     */
    public function asksForAnswer(): bool
    {
        return Option::fromValue($this->newestMessage)
            ->filter(fn (Message $newest): bool => $newest->actor_id === $this->child_actor_id)
            ->filter(static fn (Message $newest): bool => $newest->requests_answer
                && $newest->replies_to_message_id->isEmpty())
            ->isDefined();
    }

    // ----------[ Getters ]----------

    /**
     * Whether the newest message is of the one that gave the work and asks no answer, such as a thank-you.
     */
    public function endsOnRemark(): bool
    {
        return Option::fromValue($this->newestMessage)
            ->filter(fn (Message $newest): bool => $this->isGivenBy($newest->actor_id) && ! $newest->requests_answer)
            ->isDefined();
    }

    /**
     * The newest message the child wrote, for an assignment whose messages of its child were loaded.
     *
     * @return Option<string>
     */
    public function earlierReport(): Option
    {
        return Option::fromValue($this->messages->firstWhere('actor_id', $this->child_actor_id))
            ->map(static fn (Message $report): string => $report->body);
    }

    /**
     * The message the child's answer is to: the last of the parent's it received, or the brief it was started with.
     */
    public function instructionId(): string
    {
        return $this->received_message_id->getOrElse($this->message_id);
    }

    /**
     * The brief as written, if the original message is still there.
     *
     * @return Option<string>
     */
    public function brief(): Option
    {
        return Option::fromValue($this->message)->map(static fn (Message $message): string => $message->body);
    }

    /**
     * When the child was given the job it is on, for an assignment read with its job start.
     */
    public function jobStartedAt(): CarbonImmutable
    {
        return Option::fromValue($this->getAttribute('job_started_at'))->getOrElse($this->created_at->toImmutable());
    }

    /**
     * What the child reported: the newest message of the inbox when it is its own, or its message that the giver only
     * closed, such as with a thank-you; none while the newest message gives it something to do.
     *
     * @return Option<string>
     */
    public function result(): Option
    {
        if ($this->isAnsweredWithRecord()) {
            $record = new RecordReference($this->result_type->get(), $this->result_id->get());

            return new Some(__('agents.assignments.reported_record', ['record' => $record->toText()]));
        }

        return Option::fromValue($this->newestMessage)
            ->flatMap($this->reportIn(...))
            ->map(static fn (Message $report): string => $report->body);
    }

    /**
     * Reuses the newest message when it is also the instruction that started the assignment.
     */
    public function reuseNewestMessageAsBrief(): void
    {
        foreach (Option::fromValue($this->newestMessage) as $message) {
            if ($message->id === $this->message_id) {
                $this->setRelation('message', $message);
            }
        }
    }

    /**
     * Whether the report of this assignment depends on the message that the newest message answers.
     */
    public function needsQuotedReport(): bool
    {
        return Option::fromValue($this->newestMessage)->filter($this->mayCloseReport(...))->isDefined();
    }

    /**
     * The receipt again for a repeated request, refused when its key now names other work.
     */
    public function recall(string $inputDigest): self
    {
        $this->assertSameRequest($inputDigest);

        return $this;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): AgentAssignmentResource
    {
        return AgentAssignmentResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a request whose key names other work than the first time.
     */
    private function assertSameRequest(string $inputDigest): void
    {
        if ($inputDigest !== $this->input_digest) {
            throw AgentRefused::keyReused();
        }
    }

    // ----------[ Internals ]----------

    /**
     * The report the message is, or the one it closes; none for any other message.
     *
     * @param  Message  $newest
     * @return Option<Message>
     */
    private function reportIn(Message $newest): Option
    {
        if ($newest->actor_id === $this->child_actor_id) {
            return new Some($newest);
        }

        if (! $this->mayCloseReport($newest)) {
            return new None();
        }

        return Option::fromValue($newest->repliesToMessage)
            ->filter(fn (Message $report): bool => $report->actor_id === $this->child_actor_id)
            ->filter($newest->closes(...));
    }

    /**
     * Whether this message could close a report from the child.
     */
    private function mayCloseReport(Message $message): bool
    {
        return $this->isGivenBy($message->actor_id)
            && ! $message->requests_answer
            && $message->replies_to_message_id->isDefined();
    }

    /**
     * Limits the messages to those of the giver that only close a report of the child.
     *
     * @param  Builder<Message>  $messages
     * @return void
     */
    private static function closingReport(Builder $messages): void
    {
        $messages->closingMessageOf('agent_assignments.child_actor_id')->writtenByColumn('agent_assignments.parent_actor_id');
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps those about the record.
     *
     * @param  Builder<self>  $query
     * @param  RecordReference  $record
     */
    #[Scope]
    protected function about(Builder $query, RecordReference $record): void
    {
        $query->where('origin_type', $record->type)->where('origin_id', $record->id);
    }

    /**
     * Keeps those about a record.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function aboutARecord(Builder $query): void
    {
        $query->whereNotNull('origin_type');
    }

    /**
     * Keeps those of work on the record as long as its holder is the one of then.
     *
     * @param  Builder<self>  $query
     * @param  RecordReference  $record
     * @param  int  $holderRevision
     */
    #[Scope]
    protected function heldAt(Builder $query, RecordReference $record, int $holderRevision): void
    {
        $query->about($record)->where('origin_holder_revision', $holderRevision);
    }

    /**
     * Keeps those no record answered.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withoutRecordAnswer(Builder $query): void
    {
        $query->whereNull('result_type');
    }

    /**
     * Keeps those whose brief a record answered and which got no later instruction.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function answeredWithRecord(Builder $query): void
    {
        $query->whereNotNull('result_type')->where(static fn (Builder $instruction): Builder => $instruction
            ->whereNull('received_message_id')
            ->orWhereColumn('received_message_id', 'message_id'));
    }

    /**
     * Limits the query to the receipt of the request.
     *
     * @param  Builder<self>  $query
     * @param  string  $requestDigest
     */
    #[Scope]
    protected function forRequest(Builder $query, string $requestDigest): void
    {
        $query->where('request_digest', $requestDigest);
    }

    /**
     * Limits the query to the receipt of the child.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function forChildActor(Builder $query, string $actorId): void
    {
        $query->where('child_actor_id', $actorId);
    }

    /**
     * Limits the query to the receipts of the children.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $childIds
     */
    #[Scope]
    protected function forChildren(Builder $query, array $childIds): void
    {
        $query->whereIn('child_id', $childIds);
    }

    /**
     * Selects when each child was given the job it is on: the first message to it after its last report that got a reply.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withJobStart(Builder $query): void
    {
        $query
            ->select('agent_assignments.*')
            ->selectSub(<<<'SQL'
                select min(given.created_at) from messages as given
                where given.inbox_id = agent_assignments.inbox_id
                    and given.actor_id is distinct from agent_assignments.child_actor_id
                    and given.number > coalesce((
                        select max(report.number) from messages as report
                        where report.inbox_id = agent_assignments.inbox_id
                            and report.actor_id = agent_assignments.child_actor_id
                            and report.number < (
                                select max(reply.number) from messages as reply
                                where reply.inbox_id = agent_assignments.inbox_id
                                    and reply.actor_id is distinct from agent_assignments.child_actor_id
                            )
                    ), 0)
                SQL, 'job_started_at')
            ->withCasts(['job_started_at' => 'immutable_datetime']);
    }

    /**
     * Limits the query to the receipts of work whose inbox ends with a message of the child that asks for an answer.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function askingForAnswer(Builder $query): void
    {
        $query->whereHas('messages', self::newestQuestion(...));
    }

    /**
     * Limits the query to the receipts of work whose inbox does not end with a message of the child.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withoutReport(Builder $query): void
    {
        $query
            ->whereDoesntHave('messages', self::newestReport(...))
            ->whereNot(static fn (Builder $work): Builder => $work->answeredWithRecord());
    }

    /**
     * Limits the query to the receipts of work whose inbox ends with a report of the child that asks nothing.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function reported(Builder $query): void
    {
        $query
            ->whereNot(static fn (Builder $work): Builder => $work->withoutReport())
            ->whereNot(static fn (Builder $work): Builder => $work->askingForAnswer());
    }

    /**
     * Limits the query to the receipts of work whose inbox ends with a message the child wrote before the time.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $time
     */
    #[Scope]
    protected function reportedBefore(Builder $query, CarbonInterface $time): void
    {
        $query
            ->whereNot(static fn (Builder $work): Builder => $work->withoutReport())
            ->whereNot(static fn (Builder $work): Builder => $work->answeredWithRecord()
                ->where('updated_at', '>=', $time))
            ->whereDoesntHave('messages', static fn (Builder $messages): Builder => $messages->writtenSince($time));
    }

    /**
     * Takes at most so many of the receipts at random, each with the agent that gave the work.
     *
     * @param  Builder<self>  $query
     * @param  int  $size
     */
    #[Scope]
    protected function sampled(Builder $query, int $size): void
    {
        $query->inRandomOrder()->limit($size)->with('parent');
    }

    /**
     * Limits the query to the receipts given by the parent.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function forParentActor(Builder $query, string $actorId): void
    {
        $query->where('parent_actor_id', $actorId);
    }

    /**
     * Limits the query to the receipts of work whose child agent wrote in its inbox after the time.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $time
     */
    #[Scope]
    protected function repliedSince(Builder $query, CarbonInterface $time): void
    {
        $query->whereHas('messages', static fn (Builder $messages): Builder => $messages
            ->whereColumn('messages.actor_id', 'agent_assignments.child_actor_id')
            ->writtenSince($time));
    }

    /**
     * Limits the query to the receipts whose parent and child are both among the actors.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     */
    #[Scope]
    protected function betweenActors(Builder $query, array $actorIds): void
    {
        $query->whereIn('parent_actor_id', $actorIds)->whereIn('child_actor_id', $actorIds);
    }

    /**
     * Limits the query to the receipt of the work in the inbox.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
     */
    #[Scope]
    protected function forInbox(Builder $query, string $inboxId): void
    {
        $query->forInboxes([$inboxId]);
    }

    /**
     * Limits the query to the receipts of the work in the inboxes.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $inboxIds
     */
    #[Scope]
    protected function forInboxes(Builder $query, array $inboxIds): void
    {
        $query->whereIn('inbox_id', $inboxIds);
    }

    /**
     * Gives only the ids of the agents that were given the work.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function childIds(Builder $query): void
    {
        $query->select('child_id');
    }

    /**
     * Gives, within a query of agents, whether the agent was given work.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function existingForAgents(Builder $query): void
    {
        $query->selectRaw('count(*) > 0')->whereColumn('child_id', 'agents.id');
    }

    /**
     * Loads assignments and their child agents when the child agents still appear in the lists.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forUndismissedChildren(Builder $query): void
    {
        $query->whereHas('child', static fn (Builder $child): Builder => $child->undismissed())->with('child');
    }

    /**
     * Leaves out the receipts of child agents that are kept, or that have child agents of their own in the lists.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withoutKeptChildren(Builder $query): void
    {
        $query
            ->whereHas('child', static fn (Builder $child): Builder => $child->where('is_kept', false))
            ->whereNotIn('child_actor_id', self::query()->forUndismissedChildren()->select('parent_actor_id'));
    }

    /**
     * Limits the query to the receipts of child agents that have an open run or still owe a report.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forChildrenPossiblyAtWork(Builder $query): void
    {
        $query->whereHas('child', static fn (Builder $child): Builder => $child->possiblyAtWork([]));
    }

    /**
     * Narrows the messages to the newest one of the inbox, when it reports on the work.
     *
     * @param  Builder<Message>  $messages
     */
    private static function newestReport(Builder $messages): void
    {
        $newest = 'select max(newest.number) from messages newest where newest.inbox_id = agent_assignments.inbox_id';

        $messages->whereRaw("messages.number = ({$newest})")->where(self::reportingOrClosing(...));
    }

    /**
     * Narrows the messages to the newest of the inbox, when the child wrote it to ask for an answer.
     *
     * @param  Builder<Message>  $messages
     */
    private static function newestQuestion(Builder $messages): void
    {
        $newest = 'select max(newest.number) from messages newest where newest.inbox_id = agent_assignments.inbox_id';

        $messages->whereRaw("messages.number = ({$newest})")
            ->whereColumn('messages.actor_id', 'agent_assignments.child_actor_id')
            ->where('messages.requests_answer', true);
    }

    /**
     * Narrows the messages to those the child wrote and those that close the work.
     *
     * @param  Builder<Message>  $reporting
     */
    private static function reportingOrClosing(Builder $reporting): void
    {
        $reporting
            ->whereColumn('messages.actor_id', 'agent_assignments.child_actor_id')
            ->orWhere(self::closingReport(...));
    }
}
