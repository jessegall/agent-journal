<?php

declare(strict_types=1);

namespace Domain\Tasks\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Processes\Dtos\PublishedResult;
use App\Records\Contracts\ReadableModel;
use App\Records\Dtos\ReadOrder;
use App\Support\Concerns\OrdersById;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Domain\Tasks\Dtos\TaskProof;
use Domain\Tasks\Events\TaskCheckRecorded;
use Domain\Tasks\Resources\TaskCheckResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;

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
 * @property-read mixed $proof
 *
 * @mixin \Eloquent
 */
final class TaskCheck extends JournalModel implements ReadableModel
{
    use BoundedReads;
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
        $check = new self();
        $check->setProcessRun($run, $operation, $caller, $processRunId);

        $check->saveAndAssert();

        return $check;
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
        $this->raise(new TaskCheckRecorded($this->task_id, $this->id));
    }

    // ----------[ Predicates ]----------

    public function isBound(): bool
    {
        return $this->result_receipt_id !== null;
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): TaskCheckResource
    {
        return TaskCheckResource::from($this);
    }

    /**
     * A task's checks in the order they were asked for; the table has no updated_at.
     */
    public function defaultReadOrder(): ReadOrder
    {
        return ReadOrder::by(['task_checks.task_id'], 'task_checks.id');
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

    private function setProcessRun(TaskRun $run, string $operation, ActorReference $caller, string $processRunId): void
    {
        $this->task_id = $run->task_id;
        $this->task_run_id = $run->id;
        $this->run_number = $run->run_number;
        $this->operation = $operation;
        $this->caller_type = $caller->type;
        $this->caller_id = $caller->id;
        $this->process_run_id = $processRunId;
    }

    // ----------[ Queries ]----------

    /**
     * The check bound to the process run, if any.
     */
    public static function findForProcessRun(string $runId): self|null
    {
        return self::query()->ofRun($runId)->first();
    }

    /**
     * At most limit of the task's checks after the check id, newest first.
     *
     * @return Collection<int, self>
     */
    public static function findPageOf(string $taskId, string|null $afterId, int $limit): Collection
    {
        return self::query()->ofTask($taskId)->olderThan($afterId)->newestFirst()->limit($limit)->get();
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
    protected function olderThan(Builder $query, string|null $afterId): void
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
}
