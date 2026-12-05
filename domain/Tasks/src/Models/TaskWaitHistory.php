<?php

declare(strict_types=1);

namespace Domain\Tasks\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Domain\Tasks\Enums\TaskWaitChange;
use Domain\Tasks\Resources\TaskWaitHistoryResource;
use Illuminate\Database\Eloquent\Attributes\Table;

/**
 * @property string $id
 * @property string $task_wait_id
 * @property string $dependent_task_id
 * @property string $prerequisite_task_id
 * @property TaskWaitChange $change
 * @property string $actor_type
 * @property string $actor_id
 * @property string|null $reason
 * @property string|null $batch_id
 * @property CarbonImmutable $created_at
 *
 * @mixin \Eloquent
 */
#[Table('task_wait_history')]
final class TaskWaitHistory extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'change' => TaskWaitChange::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Keeps the change of the wait, made by the actor, with its reason when it has one.
     */
    public static function create(
        TaskWait $wait,
        TaskWaitChange $change,
        ActorReference $actor,
        string|null $reason,
        string|null $batchId,
    ): self {
        $taskWaitHistory = new self();
        $taskWaitHistory->setChange($wait, $change, $actor, $reason, $batchId);
        $taskWaitHistory->save();

        return $taskWaitHistory;
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): TaskWaitHistoryResource
    {
        return TaskWaitHistoryResource::from($this);
    }

    // ----------[ Internals ]----------

    private function setChange(
        TaskWait $wait,
        TaskWaitChange $change,
        ActorReference $actor,
        string|null $reason,
        string|null $batchId,
    ): void {
        $this->task_wait_id = $wait->id;
        $this->dependent_task_id = $wait->dependent_task_id;
        $this->prerequisite_task_id = $wait->prerequisite_task_id;
        $this->change = $change;
        $this->actor_type = $actor->type;
        $this->actor_id = $actor->id;
        $this->reason = $reason;
        $this->batch_id = $batchId;
    }
}
