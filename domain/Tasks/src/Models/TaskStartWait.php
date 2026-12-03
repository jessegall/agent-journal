<?php

declare(strict_types=1);

namespace Domain\Tasks\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Projects\Exceptions\ModelMissing;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\BelongsToOneActor;
use App\Support\Eloquent\Concerns\FindsForUpdate;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Domain\Tasks\Enums\TaskStartWaitEnd;
use Domain\Tasks\Events\StartWaitRecorded;
use Domain\Tasks\Events\StartWaitReviewed;
use Domain\Tasks\Resources\TaskStartWaitResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * An agent's wait to start a task it was refused on unfinished prerequisites. It stays open until the task is started
 * or ends, the agent drops it, or a newer refused start replaces it; every review and its end count up its version.
 *
 * @property string $id
 * @property string $task_id
 * @property int $version
 * @property TaskStartWaitEnd|null $end_reason
 * @property CarbonImmutable|null $ended_at
 */
final class TaskStartWait extends JournalModel implements ReadableModel
{
    use BelongsToOneActor;
    use BoundedReads;
    use FindsForUpdate;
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

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): TaskStartWaitResource
    {
        return TaskStartWaitResource::from($this);
    }

    // ----------[ Queries ]----------

    /**
     * The wait locked for a review, whichever agent keeps it: a review reads the truth again and decides nothing for
     * the agent, so the change that set it off may come from anyone.
     */
    public static function findLockedForReview(string $id): self
    {
        return self::query()->acrossActors()->whereKey($id)->lockForUpdate()->firstOr(
            ModelMissing::throwing()->for(self::class, $id),
        );
    }

    // ----------[ Scopes ]----------

    /**
     * The caller's open waits to start one task.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function openFor(Builder $query, string $taskId): void
    {
        $query->where('task_id', $taskId)->whereNull('ended_at');
    }
}
