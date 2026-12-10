<?php

declare(strict_types=1);

namespace Domain\Tasks\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\BelongsToOneActor;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Domain\Tasks\Enums\TaskStartWaitEnd;
use Domain\Tasks\Events\StartWaitRecorded;
use Domain\Tasks\Events\StartWaitReviewed;
use Domain\Tasks\Resources\TaskStartWaitResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An agent's wait to start a task it was refused on unfinished prerequisites. It stays open until the task is started
 * or ends, the agent drops it, or a newer refused start replaces it; every review and its end count up its version.
 *
 * @property string $id
 * @property string $task_id
 * @property string $actor_type
 * @property string $actor_id
 * @property int $version
 * @property TaskStartWaitEnd|null $end_reason
 * @property CarbonImmutable|null $ended_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RecordMetadata $record_metadata
 * @property-read Task $task
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class TaskStartWait extends JournalModel
{
    use BelongsToOneActor;
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'end_reason' => TaskStartWaitEnd::class,
            'ended_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The wait of an agent whose start of the task was refused, with the prerequisites it still waits on.
     *
     * @param  list<string>  $unmet
     */
    public static function create(Task $task, ActorReference $actor, array $unmet): self
    {
        $wait = new self();
        $wait->task_id = $task->id;
        $wait->version = 0;
        $wait->belongTo($actor);
        $wait->saveAndAssert();
        $wait->raise(new StartWaitRecorded($wait->id, $task->id, $task->number, $actor, $unmet));

        return $wait;
    }

    // ----------[ Mutations ]----------

    /**
     * Counts a fresh reading of the prerequisites the task still waits on; an ended wait is read no more.
     *
     * @param  list<string>  $unmet
     */
    public function review(array $unmet): void
    {
        if ($this->isEnded()) {
            return;
        }

        $this->version++;
        $this->saveAndAssert();
        $this->raise(new StartWaitReviewed($this->id, $this->task_id, $this->owningActor(), $this->version, $unmet, false));
    }

    /**
     * Ends the wait for a reason; a wait that already ended keeps its first reason.
     */
    public function endWith(TaskStartWaitEnd $reason): void
    {
        if ($this->isEnded()) {
            return;
        }

        $this->end_reason = $reason;
        $this->ended_at = CarbonImmutable::now();
        $this->version++;
        $this->saveAndAssert();
        $this->raise(new StartWaitReviewed($this->id, $this->task_id, $this->owningActor(), $this->version, [], true));
    }

    // ----------[ Predicates ]----------

    public function isEnded(): bool
    {
        return $this->ended_at !== null;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): TaskStartWaitResource
    {
        return TaskStartWaitResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * The caller's open waits.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNull('ended_at');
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
}
