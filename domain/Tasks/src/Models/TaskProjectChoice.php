<?php

declare(strict_types=1);

namespace Domain\Tasks\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use Domain\Tasks\Resources\TaskProjectChoiceResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * The projects a user chose for older tasks at once, which can be undone for a while.
 *
 * @property string $id
 * @property string $actor_id
 * @property array<string, int> $task_changes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> past()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> undoable()
 *
 * @mixin \Eloquent
 */
#[Table('task_project_choices')]
final class TaskProjectChoice extends RootModel
{
    use BelongsToOneActor;

    /**
     * The number of days a choice can be undone.
     */
    private const int UNDO_DAYS = 30;

    /**
     * @column task_changes array<string, int>  how often the project of each task had changed after the choice, by task id
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return ['task_changes' => 'array'];
    }

    // ----------[ Constructors ]----------

    /**
     * What the user chose for the tasks, which have their project already.
     *
     * @param  Actor  $actor
     * @param  list<Task>  $tasks
     * @return self
     */
    public static function create(Actor $actor, array $tasks): self
    {
        $choice = new self();

        $choice->setActor($actor);

        $choice->task_changes = array_column($tasks, 'project_changes', 'id');

        $choice->save();

        return $choice;
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the task still is where the choice put it, and was nowhere else in between.
     */
    public function stillHolds(Task $task): bool
    {
        return ($this->task_changes[$task->id] ?? null) === $task->project_changes;
    }

    // ----------[ Getters ]----------

    /**
     * How many tasks got a project.
     */
    public function taskCount(): int
    {
        return count($this->task_changes);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): TaskProjectChoiceResource
    {
        return TaskProjectChoiceResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the choices that can still be undone.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function undoable(Builder $query): void
    {
        $query->where('created_at', '>=', now()->subDays(self::UNDO_DAYS));
    }

    /**
     * Keeps the choices that can no longer be undone.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function past(Builder $query): void
    {
        $query->where('created_at', '<', now()->subDays(self::UNDO_DAYS));
    }
}
