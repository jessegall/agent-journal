<?php

declare(strict_types=1);

namespace Domain\Plans\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\NumberAllocator;
use App\Engine\Domains\RequiredText;
use App\Engine\Domains\RootModel;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordReaderData;
use App\Http\Enums\Icon;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Events\PlanCreated;
use Domain\Plans\Events\PlanDeleted;
use Domain\Plans\Events\PlanTaskRemoved;
use Domain\Plans\Events\PlanUpdated;
use Domain\Plans\Exceptions\PlanRefused;
use Domain\Plans\Http\PlanStatusAction;
use Domain\Plans\Resources\PlanResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Optional;

/**
 * A goal with phases in order, each holding tasks in order: the root of the Plans domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $title
 * @property string $brief
 * @property PlanStatus $status
 * @property-read int $task_count the plan's tasks, read with the withTaskProgress scope
 * @property-read int $finished_task_count the plan's tasks that have ended, read with the withTaskProgress scope
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, PhaseTask> $phaseTasks
 * @property-read int|null $phase_tasks_count
 * @property-read Collection<int, Phase> $phases
 * @property-read int|null $phases_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingTask(string $taskId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withId(string $id)
 * @method static \App\Engine\Domains\ModelQuery<static> withTaskProgress()
 *
 * @mixin \Eloquent
 */
#[Table('plans')]
final class Plan extends RootModel implements ListedRecord, ReadableRecord
{
    use MatchesWords;

    protected const string WORDS_COLUMN = 'title';

    private const int TITLE_MAX_LENGTH = 200;

    private const string READER_PROGRESS = 'Progress';

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => PlanStatus::Draft->value,
    ];

    protected function casts(): array
    {
        return ['status' => PlanStatus::class];
    }

    // ----------[ Constructors ]----------

    /**
     * A new draft plan with the next plan number.
     */
    public static function create(Actor $actor, CreatePlanData $data): self
    {
        $title = trim($data->title);
        self::assertValidTitle($title);

        $plan = new self();
        $plan->actor_id = $actor->getKey();
        $plan->number = NumberAllocator::of(self::class)->next();
        $plan->title = $title;
        $plan->brief = $data->brief;
        $plan->save();
        $plan->raise(new PlanCreated($plan->id, $plan->number));

        return $plan;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the plan to the given values.
     */
    public function updateWith(UpdatePlanData $data): void
    {
        if (! $data->title instanceof Optional) {
            $this->title = trim($data->title);
            self::assertValidTitle($this->title);
        }

        if (! $data->brief instanceof Optional) {
            $this->brief = $data->brief;
        }

        if (! $data->status instanceof Optional) {
            $this->assertMayChangeTo($data->status);
            $this->status = $data->status;
        }

        $this->save();
        $this->raise(new PlanUpdated($this->id, $this->status->value));
    }

    /**
     * Removes the plan; its phases and their tasks go with it through their cascading keys.
     */
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();
        $this->raise(new PlanDeleted($this->id, $this->number));

        return $deleted;
    }

    /**
     * Takes a task out of the plan, from whichever phase holds it.
     */
    public function removeTask(string $taskId): void
    {
        $this->assertHolds($taskId);
        $this->phaseTasks()->ofTask($taskId)->delete();
        $this->raise(new PlanTaskRemoved($this->id, $taskId));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the plan holds the task in one of its phases.
     */
    public function holds(string $taskId): bool
    {
        return $this->phaseTasks()->ofTask($taskId)->exists();
    }

    // ----------[ Getters ]----------

    public function asResource(): PlanResource
    {
        return PlanResource::from($this);
    }

    /**
     * The plan with its number, state, progress, brief, each phase with its tasks, and the actions its status offers.
     */
    public function toRecordReader(): RecordReaderData
    {
        $this->loadCount($this->taskProgressCounts());
        $phases = $this->phases()->inOrder()->with('phaseTasks.task')->get()->all();
        $reader = RecordReaderData::titled($this->title)
            ->withMeta("Plan {$this->number}")
            ->withState($this->status->label(), $this->status->tone())
            ->withField(self::READER_PROGRESS, $this->progressLine())
            ->withBody($this->brief);
        $reader = array_reduce($phases, self::withPhase(...), $reader);
        $actions = PlanStatusAction::offeredFor($this->status);

        return array_reduce($actions, $this->withAction(...), $reader);
    }

    /**
     * A plan as an item of the plans list, with its number, title and status.
     */
    public function toListItem(): ListPageItemData
    {
        $label = "Plan {$this->number} · {$this->title}";
        $href = route('plans.show', $this->id);
        $progress = $this->progressLine();

        return ListPageItemData::of($this->id, $label, Icon::Plan, $href)
            ->withLine($progress);
    }

    /**
     * The plan's number.
     */
    public function number(): int
    {
        return $this->number;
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

    // ----------[ Asserts ]----------

    /**
     * Fails when the plan has ended and the status differs.
     */
    private function assertMayChangeTo(PlanStatus $status): void
    {
        $this->status->assertMayChangeTo($status, fn () => PlanRefused::ended($this->number, $status->value));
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

    /**
     * A plan's or a phase's title holds 1 to 200 characters.
     */
    public static function assertValidTitle(string $title): void
    {
        RequiredText::assertFits($title, self::TITLE_MAX_LENGTH, PlanRefused::invalidTitle(...));
    }

    // ----------[ Internals ]----------

    /**
     * How far the plan has come, as its row shows it.
     */
    private function progressLine(): string
    {
        return match (true) {
            $this->status === PlanStatus::Cancelled => 'Cancelled',
            $this->task_count === 0 => 'No tasks',
            default => "{$this->finished_task_count} of {$this->task_count} tasks done",
        };
    }

    /**
     * The counts of the plan's tasks and of those that have ended, as the query loads them.
     *
     * @return array<int|string, string|callable>
     */
    private function taskProgressCounts(): array
    {
        return [
            'phaseTasks as task_count',
            'phaseTasks as finished_task_count' => self::finishedOnly(...),
        ];
    }

    /**
     * The reader with one phase on it: its goal and its tasks.
     */
    private static function withPhase(RecordReaderData $reader, Phase $phase): RecordReaderData
    {
        return $reader->withSection($phase->heading(), $phase->readerLines());
    }

    /**
     * The reader with one action of the plan on it.
     */
    private function withAction(RecordReaderData $reader, PlanStatusAction $action): RecordReaderData
    {
        return $action->addTo($reader, $this->id, $this->number);
    }

    /**
     * Keeps the plan's places whose task has ended.
     *
     * @param  Builder<PhaseTask>  $phaseTasks
     */
    private static function finishedOnly(Builder $phaseTasks): void
    {
        $phaseTasks->scopes(['ended']);
    }

    // ----------[ Scopes ]----------

    /**
     * Orders the plans newest number first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestNumberFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }

    /**
     * Limits the query to the plans that hold the task.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function holdingTask(Builder $query, string $taskId): void
    {
        $query->whereHas('phaseTasks', static fn (Builder $places) => $places->where('task_id', $taskId));
    }

    /**
     * Counts the plan's tasks, and those of them that have ended.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withTaskProgress(Builder $query): void
    {
        $query->withCount($this->taskProgressCounts());
    }
}
