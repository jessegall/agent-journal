<?php

declare(strict_types=1);

namespace Domain\Tasks\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\Accessor;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Domain\Tasks\Enums\TaskRunStatus;
use Domain\Tasks\Events\TaskRunEnded;
use Domain\Tasks\Exceptions\TaskRunFinished;
use Domain\Tasks\Models\Concerns\Api\TaskRunRelationApi;
use Domain\Tasks\Resources\TaskRunResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $task_id
 * @property int $run_number
 * @property string $started_by_type
 * @property string $started_by_id
 * @property TaskRunStatus $status
 * @property string|null $outcome
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RecordMetadata $record_metadata
 * @property-read ActorReference $starter
 * @property-read Task $task
 * @property-read Collection<int, TaskHistoryEntry> $taskHistoryEntries
 * @property-read int|null $task_history_entries_count
 * @property-read Collection<int, TaskLogEntry> $taskLogEntries
 * @property-read int|null $task_log_entries_count
 * @property-read Collection<int, TaskVerification> $taskVerifications
 * @property-read int|null $task_verifications_count
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
#[Table('task_runs')]
final class TaskRun extends JournalModel
{
    use Linkable;
    use TaskRunRelationApi;

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'run_number' => 'integer',
            'status' => TaskRunStatus::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The task's current run, opened by the starter and answering to the inbox the starter replies at, fixed from then
     * on; the caller opens it only when the task has none yet.
     */
    public static function create(Task $task, ActorReference $starter): self
    {
        $run = new self();
        $run->setOpening($task, $starter);

        $run->save();

        return $run;
    }

    // ----------[ Mutations ]----------

    /**
     * The task run finished; a run already finished is refused.
     *
     * @throws TaskRunFinished
     */
    public function finish(string $outcome): void
    {
        $this->assertNotFinished();

        $this->status = TaskRunStatus::Finished;
        $this->outcome = $outcome;
        $this->saveAndAssert();
        $this->raise(new TaskRunEnded($this->id, $this->task_id));
    }

    // ----------[ Predicates ]----------

    public function isFinished(): bool
    {
        return $this->status === TaskRunStatus::Finished;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): TaskRunResource
    {
        return TaskRunResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * The actor that started the run.
     *
     * @return Attribute<ActorReference, never>
     */
    protected function starter(): Attribute
    {
        return Accessor::get(fn () => ActorReference::fromStored($this->started_by_type, $this->started_by_id));
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses to finish a run that already finished.
     *
     * @throws TaskRunFinished
     */
    private function assertNotFinished(): void
    {
        if ($this->isFinished()) {
            throw TaskRunFinished::forRun($this->id);
        }
    }

    // ----------[ Internals ]----------

    private function setOpening(Task $task, ActorReference $starter): void
    {
        $this->task_id = $task->id;
        $this->run_number = $task->run_number;
        $this->started_by_type = $starter->type;
        $this->started_by_id = $starter->id;
        $this->status = TaskRunStatus::Running;
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function numbered(Builder $query, int $number): void
    {
        $query->where('run_number', $number);
    }

    /**
     * The runs of any of the task and run number pairs.
     *
     * @param  Builder<self>  $query
     * @param  list<array{0: string, 1: int}>  $pairs
     */
    #[Scope]
    protected function ofAnyPair(Builder $query, array $pairs): void
    {
        $query->where(fn (Builder $any) => $any->ofAnyRunPair($pairs));
    }

    /**
     * @param  Builder<self>  $query
     * @param  list<array{string, int}>  $pairs
     */
    #[Scope]
    protected function ofAnyRunPair(Builder $query, array $pairs): void
    {
        foreach ($pairs as [$taskId, $runNumber]) {
            $query->orWhere(fn (Builder $pair) => $pair->where('task_id', $taskId)->numbered($runNumber));
        }
    }

    /**
     * The task the record belongs to.
     *
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'task_id');
    }

    /**
     * The task checks of the record.
     *
     * @return HasMany<TaskVerification, $this>
     */
    public function taskVerifications(): HasMany
    {
        return $this->hasMany(TaskVerification::class, 'task_run_id');
    }

    /**
     * The task history entries of the record.
     *
     * @return HasMany<TaskHistoryEntry, $this>
     */
    public function taskHistoryEntries(): HasMany
    {
        return $this->hasMany(TaskHistoryEntry::class, 'task_run_id');
    }

    /**
     * The task log entries of the record.
     *
     * @return HasMany<TaskLogEntry, $this>
     */
    public function taskLogEntries(): HasMany
    {
        return $this->hasMany(TaskLogEntry::class, 'task_run_id');
    }
}
