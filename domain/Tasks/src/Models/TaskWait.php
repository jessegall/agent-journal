<?php

declare(strict_types=1);

namespace Domain\Tasks\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\QueryLimit;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Tasks\Data\TaskCheckNoteData;
use Domain\Tasks\Resources\TaskWaitResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * One wait of a blocked task.
 *
 * @property string $id
 * @property string $task_id
 * @property string $type
 * @property string $subject_id
 * @property ClearableOption<string> $value
 * @property string $actor_id
 * @property bool $is_met
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $problem
 * @property bool $needs_user
 * @property ClearableOption<string> $inbox_id
 * @property-read Task $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> inInbox(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> onSubjects(list<string> $subjectIds)
 * @method static \App\Engine\Domains\ModelQuery<static> outstanding(string $type)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('task_waits')]
final class TaskWait extends ChildModel
{
    use BelongsToOneActor;

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_met' => false,
        'needs_user' => false,
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'value' => ClearableOption::class,
            'problem' => ClearableOption::class,
            'is_met' => 'boolean',
            'needs_user' => 'boolean',
            'inbox_id' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Makes the task wait, for the actor who asked for it.
     *
     * @param  Task  $task
     * @param  Actor  $actor
     * @param  string  $type
     * @param  string  $subjectId
     * @param  Option<string>  $value  the time or command of a wait that names no record
     * @param  Option<string>  $inboxId  the chat the record stands in
     * @return self
     */
    public static function create(
        Task $task,
        Actor $actor,
        string $type,
        string $subjectId,
        Option $value = new None(),
        Option $inboxId = new None(),
    ): self {
        $wait = new self();

        $wait->setActor($actor);
        $wait->setTask($task);

        $wait->type = $type;
        $wait->subject_id = $subjectId;
        $wait->value = $value->getOrElse(null);
        $wait->inbox_id = $inboxId->getOrElse(null);

        $wait->save();

        return $wait;
    }

    // ----------[ Mutations ]----------

    /**
     * Moves the wait to the back of the line while its time is still the one that was read; false when it is not.
     */
    public static function claim(string $id, CarbonImmutable $seenAt): bool
    {
        $claimedAt = CarbonImmutable::now()->max($seenAt->addSecond());

        $claimed = self::queryUnder(Task::query())->whereKey($id)->where('updated_at', $seenAt)
            ->update(['updated_at' => $claimedAt]);

        return $claimed === 1;
    }

    /**
     * Notes that what the task waited for happened.
     */
    public function meet(): void
    {
        $this->is_met = true;

        $this->save();
    }

    /**
     * Notes why the command could not run, and whether a user has to act first.
     *
     * @param  TaskCheckNoteData  $note
     */
    public function noteProblem(TaskCheckNoteData $note): void
    {
        $this->fillFromData($note);

        $this->save();
    }

    /**
     * Notes that a user has to act before the wait can end.
     */
    public function noteUserNeed(): void
    {
        $this->needs_user = true;

        $this->save();
    }

    /**
     * Shows on a wait that was read that a user has to act, without keeping it.
     */
    public function showUserNeed(): void
    {
        $this->needs_user = true;

        $this->syncOriginalAttribute('needs_user');
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Task, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'task_id');
    }

    /**
     * Sets the task that waits.
     */
    public function setTask(Task $task): void
    {
        $this->root()->associate($task);
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): TaskWaitResource
    {
        return TaskWaitResource::from($this);
    }

    /**
     * Those of the subjects that a task still waits for, each once.
     *
     * @param  string  $type
     * @param  list<string>  $subjectIds
     * @return list<string>
     */
    public static function awaitedSubjects(string $type, array $subjectIds): array
    {
        $awaited = [];

        foreach (array_chunk($subjectIds, QueryLimit::RECORD_LIMIT) as $ids) {
            $waits = self::queryUnder(Task::query())->outstanding($type)->onSubjects($ids);

            array_push($awaited, ...$waits->textsOf('subject_id'));
        }

        return array_values(array_unique($awaited));
    }

    /**
     * The subjects of the type a task still waits for that stand in the inbox, each once.
     *
     * @param  string  $type
     * @param  string  $inboxId
     * @return list<string>
     */
    public static function awaitedInInbox(string $type, string $inboxId): array
    {
        $subjectIds = self::queryUnder(Task::query())->outstanding($type)->inInbox($inboxId)->textsOf('subject_id');

        return array_values(array_unique($subjectIds));
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the unmet waits of the type.
     *
     * @param  Builder<self>  $query
     * @param  string  $type
     */
    #[Scope]
    protected function outstanding(Builder $query, string $type): void
    {
        $query->where('type', $type)->where('is_met', false);
    }

    /**
     * Keeps the waits on one of the subjects.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $subjectIds
     */
    #[Scope]
    protected function onSubjects(Builder $query, array $subjectIds): void
    {
        $query->whereIn('subject_id', $subjectIds);
    }

    /**
     * Keeps the waits on records of the inbox.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
     */
    #[Scope]
    protected function inInbox(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId);
    }
}
