<?php

declare(strict_types=1);

namespace Domain\Tasks\Models;

use App\Actors\ActorReference;
use App\Actors\Concerns\HasCreator;
use App\Actors\Contracts\Actor;
use App\Agents\Models\AgentFocus;
use App\Assignments\Contracts\Assignable;
use App\Inboxes\Models\Inbox;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\Accessor;
use App\Models\Support\AssignableListing;
use App\Models\Support\Attributes\ReadOnlyRelation;
use App\Models\Support\Attributes\ResolverNarrowing;
use App\Models\Support\Concerns\FindsChangedRecords;
use App\Models\Support\Concerns\HasNumber;
use App\Models\Support\Contracts\EventSource;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalModel;
use App\Models\Support\Project\ProjectMembership;
use App\Projects\Contracts\ProjectOwned;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\Models\Project;
use App\Records\Concerns\HasProjectRecordMetadata;
use App\Records\Concerns\HasRecordDescription;
use App\Records\Contracts\Commentable;
use App\Records\Contracts\Numbered;
use App\Records\Models\AssignmentRecord;
use App\Records\Models\NumberGroup;
use App\Records\ProjectRecordMetadata;
use App\Records\RecordDescription;
use App\Records\RecordMetadata;
use App\Records\WorkCard;
use App\Support\ActorNameRegistry;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Assign\AssignmentHolder;
use App\Support\Concerns\OrdersById;
use App\Support\Data\RecordIdentity;
use App\Support\IdList;
use Carbon\CarbonImmutable;
use Domain\Tasks\Contracts\Work\Focusable;
use Domain\Tasks\Data\TaskExecutionData;
use Domain\Tasks\Database\Factories\TaskFactory;
use Domain\Tasks\Dtos\Support\TaskListQuery;
use Domain\Tasks\Dtos\TaskCard;
use Domain\Tasks\Dtos\TaskDetail;
use Domain\Tasks\Dtos\TaskExecution;
use Domain\Tasks\Dtos\TaskSummary;
use Domain\Tasks\Dtos\TaskText;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Enums\TaskTextLimit;
use Domain\Tasks\Events\TaskBlocked;
use Domain\Tasks\Events\TaskCancelled;
use Domain\Tasks\Events\TaskDescribed;
use Domain\Tasks\Events\TaskFinished;
use Domain\Tasks\Events\TaskStarted;
use Domain\Tasks\Exceptions\TaskChangedSinceRead;
use Domain\Tasks\Exceptions\TaskRestartRefused;
use Domain\Tasks\Models\Concerns\Api\TaskRelationApi;
use Domain\Tasks\Models\Concerns\PagesTaskActivity;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\Support\OrderedRecordIdList;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;
use PhpOption\None;
use PhpOption\Option;

/**
 * @property string $id
 * @property string $number_group_id
 * @property int $number
 * @property string $title
 * @property string $brief
 * @property string $creator_type
 * @property string $creator_id
 * @property int $revision
 * @property TaskStatus $status
 * @property int $run_number
 * @property string|null $result_note
 * @property string|null $block_reason
 * @property string|null $cancel_reason
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property string $project_id
 * @property-read Collection<int, AgentFocus> $agentFocuses
 * @property-read int|null $agent_focuses_count
 * @property-read AssignmentRecord|null $assignment
 * @property-read ActorReference $creator
 * @property-read Option<TaskRun> $current_run
 * @property-read Collection<int, TaskDependency> $dependentWaits
 * @property-read int|null $dependent_waits_count
 * @property-read Collection<int, TaskHistoryEntry> $historyEntries
 * @property-read int|null $history_entries_count
 * @property-read Collection<int, TaskLogEntry> $logEntries
 * @property-read int|null $log_entries_count
 * @property-read int $next_history_sequence
 * @property-read int $next_log_sequence
 * @property-read NumberGroup $numberGroup
 * @property-read Collection<int, TaskStartWait> $openStartWaits
 * @property-read int|null $open_start_waits_count
 * @property-read Project $project
 * @property-read ProjectRecordMetadata $project_record
 * @property-read RecordDescription $record_description
 * @property-read RecordMetadata $record_metadata
 * @property-read Collection<int, TaskRun> $runs
 * @property-read int|null $runs_count
 * @property-read Collection<int, TaskStartWait> $startWaits
 * @property-read int|null $start_waits_count
 * @property-read Collection<int, TaskStartWait> $startWaitsForReview
 * @property-read int|null $start_waits_for_review_count
 * @property-read string|null $state_text
 * @property-read TaskSummary $summary
 * @property-read Collection<int, TaskVerification> $verifications
 * @property-read int|null $verifications_count
 * @property-read Collection<int, TaskDependency> $waits
 * @property-read int|null $waits_count
 *
 * @method static \Domain\Tasks\Database\Factories\TaskFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[UsePolicy(TaskPolicy::class)]
#[UseFactory(TaskFactory::class)]
final class Task extends JournalModel implements
    Assignable,
    Commentable,
    EventSource,
    Focusable,
    Numbered,
    ProjectOwned,
    RootModel
{
    use AssignableListing;
    use FindsChangedRecords;
    use HasCreator;

    /**
     * @use HasFactory<TaskFactory>
     */
    use HasFactory;

    use HasNumber;
    use HasProjectRecordMetadata;
    use HasRecordDescription;
    use Linkable;
    use OrdersById;
    use PagesTaskActivity;
    use ProjectMembership;
    use TaskRelationApi;

    /**
     * The most characters a task's title holds.
     */
    public const int TITLE_CHARACTER_LIMIT = TaskTextLimit::Title->value;

    /**
     * The most characters a task's brief, result note, block reason or cancel reason holds.
     */
    public const int NOTE_CHARACTER_LIMIT = TaskTextLimit::Note->value;

    /**
     * The most blocked tasks the home page shows.
     */
    public const int BLOCKED_SHOWN_LIMIT = 3;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'open',
        'run_number' => 0,
        'revision' => 1,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TaskStatus::class,
            'revision' => 'integer',
            'run_number' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new open task an actor files, with its title and brief, in the project it belongs to.
     */
    public static function create(string $title, string $brief, Actor $creator, ProjectOwner $owner): self
    {
        $task = new self();
        $task->title = $title;
        $task->brief = $brief;
        $task->creator_type = $creator->actorType();
        $task->creator_id = $creator->actorId();
        $task->project_id = $owner->projectId();
        $task->saveAndAssert();

        return $task;
    }

    // ----------[ Mutations ]----------

    /**
     * Gives the task a new title and brief, as a new revision.
     */
    public function describe(string $title, string $brief): void
    {
        $this->title = $title;
        $this->brief = $brief;
        $this->revision++;
        $this->saveAndAssert();
        $this->raise(new TaskDescribed($this->id));
    }

    /**
     * Starts a new run for the actor, or keeps the run a started task already has, and announces it either way. An
     * ended task is not started again.
     *
     * @throws TaskRestartRefused
     */
    public function start(ActorReference $actor): void
    {
        $this->assertNotEnded();

        if ($this->status !== TaskStatus::Started) {
            $this->run_number++;
        }

        $previousStatus = $this->status;
        $this->status = TaskStatus::Started;
        $this->saveAndAssert();
        $this->raise(new TaskStarted($this->id, $actor, $previousStatus, (string) Str::ulid()));
    }

    /**
     * The task is finished, with the note given.
     */
    public function finish(string $note): void
    {
        $previousStatus = $this->status;
        $this->status = TaskStatus::Finished;
        $this->result_note = $note;
        $this->saveAndAssert();
        $this->raise(new TaskFinished($this->id, $previousStatus, (string) Str::ulid()));
    }

    /**
     * The started task is blocked, for the reason given; a task in any other state changed since it was read.
     *
     * @throws TaskChangedSinceRead
     */
    public function block(string $reason): void
    {
        $this->assertBlockable();

        $previousStatus = $this->status;
        $this->status = TaskStatus::Blocked;
        $this->block_reason = $reason;
        $this->saveAndAssert();
        $this->raise(new TaskBlocked($this->id, $previousStatus, (string) Str::ulid()));
    }

    /**
     * The task is cancelled, for the reason given.
     */
    public function cancel(string $reason): void
    {
        $previousStatus = $this->status;
        $this->status = TaskStatus::Cancelled;
        $this->cancel_reason = $reason;
        $this->saveAndAssert();
        $this->raise(new TaskCancelled($this->id, $previousStatus, (string) Str::ulid()));
    }

    // ----------[ Predicates ]----------

    public function isOpenForAssignment(): bool
    {
        return $this->status === TaskStatus::Open;
    }

    public function isCurrentRun(int $number): bool
    {
        return $number === $this->run_number;
    }

    // ----------[ Getters ]----------

    /**
     * The actor the task is assigned to; none when nobody holds it or an inbox holds it.
     *
     * @return Option<ActorReference>
     */
    public function holder(): Option
    {
        $this->loadMissing('assignment');
        $assignment = Option::fromValue($this->assignment);
        $holder = $assignment->map(static fn (AssignmentRecord $record) => $record->to_assignment->holder());

        return $holder
            ->filterNot(static fn (AssigneeIdentity $identity): bool => $identity->type === Inbox::ASSIGNEE_TYPE)
            ->map(static fn (AssigneeIdentity $identity) => ActorReference::fromStored($identity->type, $identity->id));
    }

    /**
     * The id of the inbox the task is assigned to; none when nobody holds it or an actor holds it.
     *
     * @return Option<string>
     */
    public function holdingInboxId(): Option
    {
        $this->loadMissing('assignment');
        $assignment = Option::fromValue($this->assignment);
        $holder = $assignment->map(static fn (AssignmentRecord $record) => $record->to_assignment->holder());

        return $holder
            ->filter(static fn (AssigneeIdentity $identity): bool => $identity->type === Inbox::ASSIGNEE_TYPE)
            ->map(static fn (AssigneeIdentity $identity): string => $identity->id);
    }

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): TaskResource
    {
        return TaskResource::from($this);
    }

    /**
     * Who works on the task's latest run, with the runner's label when the caller may see it, and the agent whose focus
     * the task is in; it runs now while the task is started and an actor holds it.
     *
     * @param  Option<ActorReference>  $focusingAgent
     */
    public function executionBy(
        ActorReference $runner,
        ActorNameRegistry $labels,
        bool $isHeld,
        Option $focusingAgent,
    ): TaskExecution {
        $actorLabel = $labels->nameOf($runner);

        $isRunningNow = $isHeld && $this->status === TaskStatus::Started;
        $focusedBy = $focusingAgent->map(fn (ActorReference $agent) => $labels->nameOf($agent) ?? "agent {$agent->id}");

        return new TaskExecution(
            new TaskExecutionData($runner->type, $runner->id, $actorLabel, $this->run_number, $this->status),
            $isRunningNow,
            $focusedBy,
        );
    }

    public function assignmentIdentity(): RecordIdentity
    {
        return new RecordIdentity(self::linkType(), $this->id);
    }

    public function focusIdentity(): RecordIdentity
    {
        return $this->assignmentIdentity();
    }

    /**
     * The task as a list shows it, with the holder and run its list read for the whole page.
     *
     * @param  Option<AssignmentHolder>  $holder
     */
    public function card(Option $holder, TaskExecution|null $execution = null): TaskCard
    {
        return new TaskCard(
            new WorkCard($this->id, $this->number, $this->title, $this->projectOwner(), $holder),
            $this->status,
            $execution,
        );
    }

    /**
     * The task as a read shows it, without its long texts.
     *
     * @param  Option<AssignmentHolder>  $holder
     */
    public function details(Option $holder, TaskExecution|null $execution = null): TaskDetail
    {
        return TaskDetail::ofTask($this, $holder, $execution);
    }

    /**
     * The task as a read shows it, with its long texts.
     *
     * @param  Option<AssignmentHolder>  $holder
     */
    public function detailsWithText(Option $holder, TaskExecution|null $execution = null): TaskDetail
    {
        return $this->details($holder, $execution)->withText(TaskText::ofTask($this));
    }

    /**
     * @return Option<TaskRun>
     */
    public function runNumbered(int $number): Option
    {
        return Option::fromValue($this->runs()->numbered($number)->first());
    }

    /**
     * @return Option<TaskVerification>
     */
    public function verificationOfProcessRun(string $runId): Option
    {
        return Option::fromValue($this->verifications()->ofRun($runId)->first());
    }

    /**
     * @return Option<TaskDependency>
     */
    public function waitOn(string $prerequisiteId): Option
    {
        return Option::fromValue($this->waits()->onPrerequisite($prerequisiteId)->first());
    }

    /**
     * @return Option<TaskStartWait>
     */
    public function startWaitForReview(string $waitId): Option
    {
        $found = $this->startWaitsForReview()->find($waitId);

        return Option::fromValue($found);
    }

    /**
     * @return Option<TaskStartWait>
     */
    public function startWaitOwnedBy(string $waitId, ActorReference $actor): Option
    {
        return Option::fromValue($this->startWaits()->ownedBy($actor)->find($waitId));
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<Option<TaskRun>, never>
     */
    protected function currentRun(): Attribute
    {
        return Accessor::get(function () {
            if ($this->hasNeverStarted()) {
                return None::create();
            }

            return $this->runNumbered($this->run_number);
        });
    }

    /**
     * @return Attribute<int, never>
     */
    protected function nextLogSequence(): Attribute
    {
        return Accessor::get(fn () => (int) $this->logEntries()->max('sequence') + 1);
    }

    /**
     * @return Attribute<int, never>
     */
    protected function nextHistorySequence(): Attribute
    {
        return Accessor::get(fn () => (int) $this->historyEntries()->max('sequence') + 1);
    }

    /**
     * The task as a list shows it: its number and title.
     *
     * @return Attribute<TaskSummary, never>
     */
    protected function summary(): Attribute
    {
        return Accessor::get(function () {
            $changedAt = CarbonImmutable::parse((string) ($this->updated_at ?? $this->created_at));

            return new TaskSummary($this->number, $this->title, $this->status, $changedAt);
        });
    }

    /**
     * The words the task's current state was entered with: the finish note, the block reason or the cancel reason;
     * none for an open or started task.
     *
     * @return Attribute<string|null, never>
     */
    protected function stateText(): Attribute
    {
        return Accessor::get(fn () => match ($this->status) {
            TaskStatus::Finished => $this->result_note,
            TaskStatus::Blocked => $this->block_reason,
            TaskStatus::Cancelled => $this->cancel_reason,
            TaskStatus::Open, TaskStatus::Started => null,
        });
    }

    // ----------[ Relations ]----------

    /**
     * The focus of each agent that works on this task now.
     *
     * @return MorphMany<AgentFocus, $this>
     */
    #[ReadOnlyRelation]
    public function agentFocuses(): MorphMany
    {
        return $this->morphMany(AgentFocus::class, 'focused');
    }

    /**
     * The task's assignment row, when anyone holds it.
     *
     * @return HasOne<AssignmentRecord, $this>
     */
    public function assignment(): HasOne
    {
        return $this->hasOne(AssignmentRecord::class, 'record_id')->where('record_type', self::linkType());
    }

    /**
     * @return HasMany<TaskRun, $this>
     */
    public function runs(): HasMany
    {
        return $this->hasMany(TaskRun::class);
    }

    /**
     * @return HasMany<TaskVerification, $this>
     */
    public function verifications(): HasMany
    {
        return $this->hasMany(TaskVerification::class);
    }

    /**
     * @return HasMany<TaskLogEntry, $this>
     */
    public function logEntries(): HasMany
    {
        return $this->hasMany(TaskLogEntry::class);
    }

    /**
     * @return HasMany<TaskHistoryEntry, $this>
     */
    public function historyEntries(): HasMany
    {
        return $this->hasMany(TaskHistoryEntry::class);
    }

    /**
     * The task's loaded waits on any of these tasks.
     *
     * @param  string|list<string>  ...$ids
     * @return array<int, TaskDependency>
     */
    public function waitsWithin(array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        $within = $this->waits->filter(static fn (TaskDependency $wait) => $wait->waitsOnAnyOf($flatIds));

        return $within->values()->all();
    }

    /**
     * @return HasMany<TaskDependency, $this>
     */
    public function waits(): HasMany
    {
        return $this->hasMany(TaskDependency::class, 'dependent_task_id');
    }

    /**
     * @return HasMany<TaskDependency, $this>
     */
    public function dependentWaits(): HasMany
    {
        return $this->hasMany(TaskDependency::class, 'prerequisite_task_id');
    }

    /**
     * @return HasMany<TaskStartWait, $this>
     */
    public function startWaits(): HasMany
    {
        return $this->hasMany(TaskStartWait::class);
    }

    /**
     * @return HasMany<TaskStartWait, $this>
     */
    public function openStartWaits(): HasMany
    {
        $waits = $this->startWaits();
        $waits->open();

        return $waits;
    }

    /**
     * @return HasMany<TaskStartWait, $this>
     */
    public function startWaitsForReview(): HasMany
    {
        $waits = $this->startWaits();
        $waits->acrossActors();

        return $waits;
    }

    // ----------[ Asserts ]----------

    private function assertBlockable(): void
    {
        if ($this->status !== TaskStatus::Started) {
            throw TaskChangedSinceRead::notBlockable($this->number, $this->status);
        }
    }

    /**
     * @throws TaskChangedSinceRead when the task is not started
     */
    public function assertFocusable(): void
    {
        if ($this->status !== TaskStatus::Started) {
            throw TaskChangedSinceRead::notFocusable($this->number, $this->status);
        }
    }

    /**
     * Refuses to start a task that already ended.
     *
     * @throws TaskRestartRefused
     */
    private function assertNotEnded(): void
    {
        if ($this->status->hasEnded()) {
            throw TaskRestartRefused::forTask($this->number, $this->status->value);
        }
    }

    // ----------[ Scopes ]----------

    /**
     * The tasks of a list in id order: those matching its search and states, kept to or without the ids it names.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function listedBy(Builder $query, TaskListQuery $list): void
    {
        $query->matching($list->search)->inStates($list->states)->orderBy('id');

        if ($list->amongIds->isDefined()) {
            $query->amongIds($list->amongIds->get());
        }

        if ($list->amongSelected->isDefined()) {
            $query->amongSelectedIds($list->amongSelected->get());
        }

        if ($list->outsideSelected->isDefined()) {
            $query->outsideSelectedIds($list->outsideSelected->get());
        }
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function checkedByProcessRun(Builder $query, string $runId): void
    {
        $query->whereHas('verifications', static fn (Builder $verifications) => $verifications->ofRun($runId));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function hasRun(Builder $query, string $runId): void
    {
        $query->whereHas('runs', static fn (Builder $runs) => $runs->whereKey($runId));
    }

    /**
     * Tasks whose brief matches the LIKE pattern without regard to case, served by the brief trigram index.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function briefLike(Builder $query, string $pattern): void
    {
        $query->whereLike('brief', $pattern, caseSensitive: false);
    }

    /**
     * Tasks whose ids the subquery selects, such as the ids an actor holds.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function amongSelectedIds(Builder $query, QueryBuilder $ids): void
    {
        $query->whereIn('id', $ids);
    }

    /**
     * Tasks whose ids the subquery does not select, such as the ids anyone holds.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function outsideSelectedIds(Builder $query, QueryBuilder $ids): void
    {
        $query->whereNotIn('id', $ids);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function madeBy(Builder $query, ActorReference $creator): void
    {
        $query->where('creator_type', $creator->type)->where('creator_id', $creator->id);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function oldestMadeFirst(Builder $query): void
    {
        $query->oldest('id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function createdBetween(Builder $query, CarbonImmutable $from, CarbonImmutable $until): void
    {
        $query->whereBetween('created_at', [$from, $until]);
    }

    /**
     * Tasks whose work is not over: open, started or blocked.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unfinished(Builder $query): void
    {
        $query->whereIn('status', TaskStatus::unfinished());
    }

    /**
     * Orders by each id's place in the list, with the ids passed as bindings.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inListedOrder(Builder $query, OrderedRecordIdList $ids): void
    {
        $query->orderByListPosition('id', $ids->ids);
    }

    /**
     * The open tasks.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->where('status', TaskStatus::Open);
    }

    /**
     * The blocked tasks, longest blocked first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function blockedLongestFirst(Builder $query): void
    {
        $query->where('status', TaskStatus::Blocked)->orderBy('updated_at')->orderBy('id');
    }

    /**
     * The blocked tasks the home page shows, the longest blocked first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function blockedShown(Builder $query): void
    {
        $query->blockedLongestFirst()->limit(self::BLOCKED_SHOWN_LIMIT);
    }

    /**
     * The tasks finished since the moment.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function finishedSince(Builder $query, CarbonImmutable $since): void
    {
        $query->where('status', TaskStatus::Finished)->where('updated_at', '>=', $since);
    }

    /**
     * The finished tasks.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function finished(Builder $query): void
    {
        $query->where('status', TaskStatus::Finished);
    }

    /**
     * The rows of the given title.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withTitle(Builder $query, string $title): void
    {
        $query->where('title', $title);
    }

    /**
     * The number group the record belongs to.
     *
     * @return BelongsTo<NumberGroup, $this>
     */
    public function numberGroup(): BelongsTo
    {
        return $this->belongsTo(NumberGroup::class, 'number_group_id');
    }

    private function hasNeverStarted(): bool
    {
        return $this->run_number === 0;
    }
}
