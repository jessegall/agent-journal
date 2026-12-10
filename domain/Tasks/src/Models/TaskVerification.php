<?php

declare(strict_types=1);

namespace Domain\Tasks\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\Accessor;
use App\Models\Support\JournalModel;
use App\Processes\Dtos\PublishedResult;
use App\Records\RecordMetadata;
use App\Support\Concerns\OrdersById;
use Carbon\CarbonImmutable;
use Domain\Tasks\Dtos\TaskProof;
use Domain\Tasks\Events\TaskVerificationRecorded;
use Domain\Tasks\Resources\TaskVerificationResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $task_id
 * @property string $task_run_id
 * @property int $run_number
 * @property string $operation
 * @property string $caller_type
 * @property string $caller_id
 * @property string $process_run_id
 * @property string|null $result_receipt_id
 * @property string|null $outcome
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable|null $bound_at
 * @property-read TaskProof $proof
 * @property-read RecordMetadata $record_metadata
 * @property-read Task $task
 * @property-read TaskRun $taskRun
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class TaskVerification extends JournalModel
{
    use Linkable;
    use OrdersById;

    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'run_number' => 'integer',
            'bound_at' => 'datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The check of the task run the caller asked for, bound to the process run it opened.
     */
    public static function create(
        TaskRun $run,
        string $operation,
        ActorReference $caller,
        string $processRunId,
    ): self {
        $verification = new self();
        $verification->setProcessRun($run, $operation, $caller, $processRunId);

        $verification->saveAndAssert();

        return $verification;
    }

    // ----------[ Mutations ]----------

    /**
     * Binds the process run's published result once: a check already bound keeps its first result.
     */
    public function bind(PublishedResult $result): void
    {
        if ($this->result_receipt_id !== null) {
            return;
        }

        $this->result_receipt_id = $result->receiptId;
        $this->outcome = $result->outcome->value;
        $this->bound_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new TaskVerificationRecorded($this->task_id, $this->id));
    }

    // ----------[ Predicates ]----------

    public function isBound(): bool
    {
        return $this->result_receipt_id !== null;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): TaskVerificationResource
    {
        return TaskVerificationResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * The check as Tasks' proofs read gives it, no model leaving the domain.
     *
     * @return Attribute<TaskProof, never>
     */
    protected function proof(): Attribute
    {
        return Accessor::get(fn () => $this->taskProof());
    }

    // ----------[ Internals ]----------

    private function taskProof(): TaskProof
    {
        $createdAt = CarbonImmutable::parse($this->created_at);
        $boundAt = $this->boundAt();

        return new TaskProof(
            $this->id,
            $this->operation,
            $this->run_number,
            $this->caller_type,
            $this->caller_id,
            $this->process_run_id,
            $this->result_receipt_id,
            $this->outcome,
            $createdAt,
            $boundAt,
        );
    }

    private function setProcessRun(TaskRun $run, string $operation, ActorReference $caller, string $runId): void
    {
        $this->task_id = $run->task_id;
        $this->task_run_id = $run->id;
        $this->run_number = $run->run_number;
        $this->operation = $operation;
        $this->caller_type = $caller->type;
        $this->caller_id = $caller->id;
        $this->process_run_id = $runId;
    }

    // ----------[ Scopes ]----------

    /**
     * The run's check.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofRun(Builder $query, string $runId): void
    {
        $query->where('process_run_id', $runId);
    }

    /**
     * The task's checks.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofTask(Builder $query, string $taskId): void
    {
        $query->where('task_id', $taskId);
    }

    /**
     * The checks older than that check; all of them with none.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function olderThan(Builder $query, string|null $afterId = null): void
    {
        $query->when($afterId !== null, fn (Builder $older) => $older->where('id', '<', $afterId));
    }

    private function boundAt(): CarbonImmutable|null
    {
        if ($this->bound_at === null) {
            return null;
        }

        return CarbonImmutable::parse($this->bound_at);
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
     * The task run the record belongs to.
     *
     * @return BelongsTo<TaskRun, $this>
     */
    public function taskRun(): BelongsTo
    {
        return $this->belongsTo(TaskRun::class, 'task_run_id');
    }
}
