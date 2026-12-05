<?php

declare(strict_types=1);

namespace Domain\Tasks\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Records\Dtos\ReadOrder;
use App\Support\Concerns\OrdersById;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Domain\Tasks\Dtos\TaskTransition;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Concerns\TaskSequence;
use Domain\Tasks\Resources\TaskHistoryEntryResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;

/**
 * @property string $id
 * @property string $task_id
 * @property string|null $task_run_id
 * @property int|null $run_number
 * @property string $actor_type
 * @property string $actor_id
 * @property TaskStatus $from_state
 * @property TaskStatus $to_state
 * @property string|null $text
 * @property int $sequence
 * @property CarbonImmutable $created_at
 * @property-read mixed $transition
 *
 * @mixin \Eloquent
 */
#[Table('task_history')]
final class TaskHistoryEntry extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;
    use OrdersById;
    use TaskSequence;

    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'run_number' => 'integer',
            'from_state' => TaskStatus::class,
            'to_state' => TaskStatus::class,
            'sequence' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Appends the task's change under the id its fact names, after the task's last entry; the caller holds the task's
     * row, so two changes of one task never take the same place.
     */
    public static function create(
        string $id,
        Task $task,
        TaskRun|null $run,
        ActorReference $actor,
        TaskStatus $fromStatus,
        string|null $text,
    ): self {
        $entry = new self();
        $entry->setChange($id, $task, $run, $actor, $fromStatus, $text);
        $entry->save();

        return $entry;
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): TaskHistoryEntryResource
    {
        return TaskHistoryEntryResource::from($this);
    }

    /**
     * The entries of one task in their order; the table has no updated_at.
     */
    public function defaultReadOrder(): ReadOrder
    {
        return ReadOrder::by(['task_history.task_id', 'task_history.sequence'], 'task_history.id');
    }

    // ----------[ Accessors ]----------

    /**
     * The entry as Tasks' history read gives it, no model leaving the domain.
     *
     * @return Attribute<TaskTransition, never>
     */
    protected function transition(): Attribute
    {
        return Accessor::get(fn () => $this->taskTransition());
    }

    // ----------[ Internals ]----------

    private function taskTransition(): TaskTransition
    {
        $createdAt = CarbonImmutable::parse($this->created_at);

        return new TaskTransition(
            $this->id,
            $this->run_number,
            $this->actor_type,
            $this->actor_id,
            $this->from_state,
            $this->to_state,
            $this->text,
            $this->sequence,
            $createdAt,
        );
    }

    private static function lastSequenceOf(string $taskId): int
    {
        return (int) self::query()->ofTask($taskId)->max('sequence');
    }

    private function setChange(
        string $id,
        Task $task,
        TaskRun|null $run,
        ActorReference $actor,
        TaskStatus $fromStatus,
        string|null $text,
    ): void {
        $this->task_id = $task->id;
        $this->task_run_id = $run?->id;
        $this->run_number = $run?->run_number;
        $this->actor_type = $actor->type;
        $this->actor_id = $actor->id;
        $this->from_state = $fromStatus;
        $this->to_state = $task->status;
        $this->text = $text;
        $this->sequence = self::lastSequenceOf($task->id) + 1;

        $this->id = $id;
    }

    // ----------[ Queries ]----------

    /**
     * At most limit of the task's entries before the sequence, newest first, ordered by (sequence, id).
     *
     * @return Collection<int, self>
     */
    public static function findPageOf(string $taskId, int|null $beforeSequence, int $limit): Collection
    {
        return self::query()->ofTask($taskId)
            ->before($beforeSequence)
            ->newestSequenceFirst()
            ->newestFirst()
            ->limit($limit)
            ->get();
    }
}
