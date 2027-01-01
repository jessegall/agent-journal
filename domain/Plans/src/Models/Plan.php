<?php

declare(strict_types=1);

namespace Domain\Plans\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Contracts\AddressedRecord;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Domains\FoundByAny;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ListedByOwner;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\Concerns\TransfersToActor;
use App\Engine\Records\Contracts\TransferableRecord;
use App\Engine\Search\Attributes\FoundAs;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Attributes\WrittenBy;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Enums\Icon;
use App\Http\Attributes\Dialog;
use App\Http\Attributes\LeadingActionSignal;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Comments\Attributes\TakesComments;
use Domain\Core\Inboxes\Attributes\Mentionable;
use Domain\Core\Inboxes\Enums\ColumnMatch;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Data\PlanActionsData;
use Domain\Plans\Data\PlanListItemData;
use Domain\Plans\Data\PlanProgressData;
use Domain\Plans\Data\PlanReaderData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Events\PlanCompleted;
use Domain\Plans\Events\PlanCreated;
use Domain\Plans\Events\PlanDeleted;
use Domain\Plans\Events\PlanEvent;
use Domain\Plans\Events\PlanOwnerChanged;
use Domain\Plans\Events\PlanTaskRemoved;
use Domain\Plans\Events\PlanUpdated;
use Domain\Plans\Exceptions\PlanRefused;
use Domain\Plans\Http\Dialogs\AddPhaseTaskDialog;
use Domain\Plans\Models\Concerns\Api\PlanRelationApi;
use Domain\Plans\Resources\PlanResource;
use Domain\Plans\Support\PlanMainActorReader;
use Domain\Plans\Support\PlanProgressReader;
use Domain\Tags\Attributes\TakesTags;
use Domain\Tasks\Contracts\TaskContract;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskRecordEvent;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;

/**
 * A goal with phases in order, each holding tasks in order: the root of the Plans domain.
 *
 * @implements ApiRecordProvider<PlanResource>
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $title
 * @property ClearableOption<string> $brief
 * @property PlanStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $approved_by_actor_id
 * @property ClearableOption<string> $created_in_inbox_id
 * @property string $main_actor_id
 * @property ClearableOption<string> $approval_id
 * @property-read Collection<int, PhaseTask> $phaseTasks
 * @property-read int|null $phase_tasks_count
 * @property-read Collection<int, Phase> $phases
 * @property-read int|null $phases_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forPanelList()
 * @method static \App\Engine\Domains\ModelQuery<static> holdingTask(string ...$taskIds)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingTerms(list<string> $attributes, \App\Engine\Search\Dto\SearchTerms $terms)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> lastChangedFirst(int $count)
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> underway()
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> withStatuses(\Domain\Plans\Enums\PlanStatus ...$statuses)
 * @method static \App\Engine\Domains\ModelQuery<static> withTasksInOrder()
 *
 * @mixin \Eloquent
 */
#[ListedByOwner]
#[TakesComments]
#[Table('plans')]
#[SequenceNumber('number')]
#[Dialog(AddPhaseTaskDialog::class)]
#[LeadingActionSignal(PlanEvent::class)]
#[FoundAs(Icon::Flag, 'plans.search.plan')]
#[ReloadSignal(PlanEvent::class, TaskRecordEvent::class)]
#[Searchable('title', 'brief', 'phases.title', 'phases.goal')]
#[TakesTags('plans.index', 'plans.title', 'plans.landing.count')]
#[Mentionable(['plan'], [
    'number' => ColumnMatch::Number,
    'title' => ColumnMatch::CloseText,
])]
#[WrittenBy]
final class Plan extends RootModel implements
    ActionableRecord,
    AddressedRecord,
    ApiRecordProvider,
    ListedRecord,
    ReadableRecord,
    SearchableRecord,
    TransferableRecord
{
    use MatchesNumber;
    use MatchesWords;
    use PlanRelationApi;
    use TransfersToActor {
        handTo as private __handTo;
    }

    protected const string WORDS_COLUMN = 'title';

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['status' => PlanStatus::Draft];

    /**
     * Which yes given ahead approved the plan stays inside the domain.
     *
     * @var list<string>
     */
    protected $hidden = ['approval_id'];

    /**
     * The counts read for this instance of the plan.
     */
    private PlanProgressData $taskProgress;

    /**
     * The current tasks by id, with deleted tasks omitted.
     *
     * @var array<string, TaskContract>
     */
    private array $tasks = [];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'status' => PlanStatus::class,
            'brief' => ClearableOption::class,
            'approved_by_actor_id' => ClearableOption::class,
            'approval_id' => ClearableOption::class,
            'created_in_inbox_id' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new draft plan with the next plan number.
     *
     * @param  Actor  $actor
     * @param  string  $mainActorId
     * @param  Option<string>  $inboxId
     * @param  CreatePlanData  $data
     * @return self
     */
    public static function create(Actor $actor, string $mainActorId, Option $inboxId, CreatePlanData $data): self
    {
        $plan = new self();

        $plan->setActor($actor);

        $plan->fillFromData($data);

        $plan->created_in_inbox_id = $inboxId;
        $plan->main_actor_id = $mainActorId;

        $plan->save();

        $plan->raise(new PlanCreated($plan->id, $plan->number, $mainActorId, $inboxId));

        return $plan;
    }

    // ----------[ Mutations ]----------

    /**
     * Gives the plan to the actor, and with it to the main agent above that one.
     */
    #[Override]
    public function handTo(Actor $receiver): void
    {
        $previousMainActorId = $this->main_actor_id;
        $owners = Container::getInstance()->make(PlanMainActorReader::class);

        $this->main_actor_id = $owners->mainActorIdOf($receiver);

        $this->__handTo($receiver);

        $this->raise(new PlanOwnerChanged(
            $this->id,
            $this->main_actor_id,
            $previousMainActorId,
            $this->created_in_inbox_id,
        ));
    }

    /**
     * Changes the plan to the given values.
     */
    public function updateWith(UpdatePlanData $data): void
    {
        $previousStatus = $this->status;

        $this->assertMayChange($data);

        $this->fillFromData($data, fn (mixed $value) => $this->status->assertGiven($value, $this->endedRefusalOf(...)));

        if ($this->status->is(PlanStatus::Draft)) {
            $this->approved_by_actor_id->clear();
            $this->approval_id->clear();
        }

        $this->save();

        if ($this->isCompletedNow($previousStatus)) {
            $this->raise(new PlanCompleted($this->id, $this->main_actor_id, $this->status, $previousStatus));

            return;
        }

        $this->raise(new PlanUpdated($this->id, $this->main_actor_id, $this->status, $previousStatus));
    }

    /**
     * Keeps the user who says yes to a plan that is not approved yet, saved with the next change of it; only a user
     * approves.
     *
     * @param  Actor  $actor
     * @param  UserActorType  $users
     * @return void
     */
    public function keepApprover(Actor $actor, UserActorType $users): void
    {
        if (! $users->includes($actor)) {
            throw PlanRefused::onlyUsersApprove($this->number);
        }

        if ($this->status->is(PlanStatus::Approved)) {
            return;
        }

        $this->approved_by_actor_id = new Some($actor->actorId());

        $this->approval_id->clear();
    }

    /**
     * Keeps the user whose yes given ahead approves the plan, saved with the next change of it.
     */
    public function keepAheadApprover(Actor $user, string $approvalId): void
    {
        $this->approved_by_actor_id = new Some($user->actorId());
        $this->approval_id = new Some($approvalId);
    }

    /**
     * Has an approved or started plan wait for a user again, approved by nobody.
     */
    public function holdForApproval(): void
    {
        $previousStatus = $this->status;

        $this->status = PlanStatus::AwaitingApproval;

        $this->approved_by_actor_id->clear();
        $this->approval_id->clear();

        $this->save();

        $this->raise(new PlanUpdated($this->id, $this->main_actor_id, $this->status, $previousStatus));
    }

    /**
     * Removes the plan; its phases and their tasks go with it through their cascading keys.
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new PlanDeleted($this->id, $this->number, $this->main_actor_id));

        return $deleted;
    }

    /**
     * Takes a task out of the plan, from whichever phase holds it.
     */
    public function removeTask(TaskContract $task): void
    {
        $this->assertIsWritten();
        $this->assertHolds($task->id);

        $this->phaseTasksOf($task->id)->delete();
        $this->raise(new PlanTaskRemoved($this->id, $task->id, $this->main_actor_id));
    }

    /**
     * Adds a phase after the plan's last one.
     */
    public function addPhase(CreatePhaseData $data): Phase
    {
        $this->assertIsWritten();

        return $this->createPhase($data);
    }

    // ----------[ Relations ]----------

    /**
     * The plan's phases.
     *
     * @return HasMany<Phase, $this>
     */
    public function phases(): HasMany
    {
        return $this->hasMany(Phase::class);
    }

    /**
     * The plan's task places across all its phases.
     *
     * @return HasMany<PhaseTask, $this>
     */
    public function phaseTasks(): HasMany
    {
        return $this->hasMany(PhaseTask::class);
    }

    /**
     * The place of the task in the plan; nothing for a task the plan does not hold.
     *
     * @param  string  $taskId
     * @return HasMany<PhaseTask, $this>
     */
    public function phaseTasksOf(string $taskId): HasMany
    {
        return $this->phaseTasks()->forTask($taskId);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the plan holds the task in one of its phases.
     */
    public function holds(string $taskId): bool
    {
        return $this->hasPhaseTasksOf($taskId);
    }

    /**
     * Whether the plan was given the counts of its tasks.
     */
    public function hasTaskProgress(): bool
    {
        return isset($this->taskProgress);
    }

    /**
     * Whether every phase has tasks and all of them ended, at least one of them completed.
     */
    public function isDone(): bool
    {
        $progress = $this->taskProgress();

        return $progress->done === $progress->total
            && $this->hasTasksInEveryPhase()
            && $this->firstTaskIn(TaskStatus::Completed)->isDefined();
    }

    /**
     * Whether each phase of the plan has at least one task.
     */
    private function hasTasksInEveryPhase(): bool
    {
        // Keep the task lookup correlated to each phase selected by this plan's indexed id.
        return $this->phases()
            ->whereDoesntHave('phaseTasks', static fn (Builder $tasks): Builder => $tasks->offset(0))
            ->doesntExist();
    }

    // ----------[ Getters ]----------

    /**
     * The plan's owner, then those who have the tasks that are being worked on.
     *
     * @return list<string>
     */
    public function workerIds(): array
    {
        $this->taskProgress();

        $workerIds = [$this->actor_id];

        foreach ($this->taskIds() as $id) {
            $task = $this->tasks[$id] ?? null;

            if ($task?->status === TaskStatus::Started) {
                array_push($workerIds, ...$task->holderActorId);
            }
        }

        return array_values(array_unique($workerIds));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchHit(): SearchHit
    {
        return SearchHit::of($this, 'plans.show', "#{$this->number} {$this->title}")->withLine($this->status->label());
    }

    /**
     * The plan with its current task progress, leaving out tasks that were deleted.
     *
     * @param  array<string, TaskContract>  $tasks  the tasks by their id
     * @return self
     */
    public function withTaskProgress(array $tasks): self
    {
        $inOrder = [];

        foreach ($this->taskIds() as $taskId) {
            if (array_key_exists($taskId, $tasks)) {
                $inOrder[$taskId] = $tasks[$taskId];
            }
        }

        $this->tasks = $inOrder;

        $this->taskProgress = PlanProgressData::ofTasks($this->tasks);

        return $this;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function address(): string
    {
        return route('plans.show', $this->id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openLabel(): string
    {
        return __('plans.addressed_record.open_label');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): PlanResource
    {
        return PlanResource::from($this);
    }

    /**
     * The plan with its number, state, progress, brief, each phase with its tasks, and the actions its status offers.
     */
    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return PlanReaderData::from($this);
    }

    /**
     * A plan as an item of the plans list, with its number, title and status.
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return PlanListItemData::from($this);
    }

    /**
     * The plan's number.
     */
    public function number(): int
    {
        return $this->number;
    }

    /**
     * The ids of the tasks the plan holds, across all its phases.
     *
     * @return list<string>
     */
    public function taskIds(): array
    {
        if ($this->relationLoaded('phaseTasks')) {
            return $this->phaseTasks->map(self::taskIdOf(...))->values()->all();
        }

        return $this->phaseTasks()->textsOf('task_id');
    }

    /**
     * The first task of the plan in one of the statuses, in the order of its phases; a task that is
     * gone is passed over.
     *
     * @param  TaskStatus  ...$statuses
     * @return Option<TaskContract>
     */
    public function firstTaskIn(TaskStatus ...$statuses): Option
    {
        $this->taskProgress();

        foreach ($this->tasks as $task) {
            if ($task->status->isOneOf(...$statuses)) {
                return new Some($task);
            }
        }

        return new None();
    }

    /**
     * The current task at a place in the plan, if it still exists.
     *
     * @param  PhaseTask  $place
     * @return Option<TaskContract>
     */
    public function taskAt(PhaseTask $place): Option
    {
        $this->taskProgress();

        return Option::fromValue($this->tasks[$place->task_id] ?? null);
    }

    /**
     * How far the plan has come, as its row shows it, from its tasks as they are now.
     */
    public function progressLine(): string
    {
        if ($this->status->is(PlanStatus::Cancelled)) {
            return $this->status->label();
        }

        return $this->taskProgress()->line;
    }

    /**
     * How the plan stands, with its progress behind it; a cancelled plan has none any more.
     */
    public function standingLine(): string
    {
        if ($this->status->is(PlanStatus::Cancelled)) {
            return $this->status->label();
        }

        return __('plans.progress_line.with_status', [
            'status' => $this->status->label(),
            'progress' => $this->progressLine(),
        ]);
    }

    /**
     * The counts of the plan's tasks as they stand now.
     */
    public function taskProgress(): PlanProgressData
    {
        if (! $this->hasTaskProgress()) {
            Container::getInstance()->make(PlanProgressReader::class)->count([$this]);
        }

        return $this->taskProgress;
    }

    /**
     * The plan's actions, the same in its list item's menu and on its reader.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return PlanActionsData::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a change of its texts while a user looks at it or approved it, and a step its status does not lead to.
     */
    private function assertMayChange(UpdatePlanData $data): void
    {
        if (is_string($data->title) || is_string($data->brief)) {
            $this->assertIsWritten();
        }

        if (
            $data->status instanceof PlanStatus
            && ! $this->status->isEnded()
            && ! $this->status->leadsTo($data->status)
        ) {
            throw PlanRefused::noSuchStep($this->number, $this->status->label(), $data->status->label());
        }
    }

    /**
     * Refuses a change of what stands in the plan while it awaits approval or is approved: it goes back to draft first.
     */
    public function assertIsWritten(): void
    {
        if ($this->status->isOneOf(PlanStatus::AwaitingApproval, PlanStatus::Approved)) {
            throw PlanRefused::notDraft($this->number, $this->status->label());
        }
    }

    /**
     * Fails unless the plan holds the task.
     */
    private function assertHolds(string $taskId): void
    {
        if (! $this->holds($taskId)) {
            throw PlanRefused::taskNotPlanned($this->number, $taskId);
        }
    }

    // ----------[ Internals ]----------

    /**
     * Whether the plan is completed now and was not before the change.
     */
    private function isCompletedNow(PlanStatus $previousStatus): bool
    {
        return $this->status->is(PlanStatus::Completed) && $previousStatus->isNot(PlanStatus::Completed);
    }

    /**
     * The model's refusal of a move to the status after it ended.
     */
    private function endedRefusalOf(PlanStatus $next): PlanRefused
    {
        return PlanRefused::ended($this->number, $next->value);
    }

    /**
     * The id of the task the place holds.
     */
    private static function taskIdOf(PhaseTask $phaseTask): string
    {
        return $phaseTask->task_id;
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the plans in one of the statuses.
     *
     * @param  Builder<self>  $query
     * @param  PlanStatus  ...$statuses
     */
    #[Scope]
    protected function withStatuses(Builder $query, PlanStatus ...$statuses): void
    {
        $query->whereIn('status', $statuses);
    }

    /**
     * Keeps the plans that are worked on, or start with their first task.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function underway(Builder $query): void
    {
        $query->whereIn('status', [PlanStatus::Approved, PlanStatus::Started]);
    }

    /**
     * Keeps the plans that hold one of the tasks in their phases.
     *
     * @param  Builder<self>  $query
     * @param  string  ...$taskIds
     */
    #[Scope]
    protected function holdingTask(Builder $query, string ...$taskIds): void
    {
        // The plans are fetched by the ids the tasks' places give, so no other plan is looked at.
        FoundByAny::keep($query, [
            PhaseTask::queryUnder(self::query())->whereIn('task_id', $taskIds)->select('plan_id')->toBase(),
        ]);
    }

    /**
     * Loads the phases of each plan in their order, each with its tasks in order.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withTasksInOrder(Builder $query): void
    {
        $query->with([
            'phases' => static fn (HasMany $phases): HasMany => $phases->inOrder()->with('phaseTasksInOrder'),
        ]);
    }

    /**
     * Keeps the few plans changed last, the last first.
     *
     * @param  Builder<self>  $query
     * @param  int  $count
     */
    #[Scope]
    protected function lastChangedFirst(Builder $query, int $count): void
    {
        $query->latest('updated_at')->limit($count);
    }

    /**
     * Gives the plans with only what an item of a list shows, the last changed first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forPanelList(Builder $query): void
    {
        $query->select(['id', 'number', 'title', 'status', 'updated_at'])->latest('updated_at');
    }
}
