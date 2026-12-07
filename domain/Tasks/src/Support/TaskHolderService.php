<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Actors\ActorReference;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Records\AssignmentRecordResolver;
use App\Support\Assign\Assignment;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Tasks\Models\Task;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Who works on a task: the actor the task is assigned to; a task nobody holds, or an inbox holds, has none.
 */
final readonly class TaskHolderService
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private AssignmentRecordResolver $record,

        // ----------[ Dependencies ]----------

    ) {}

    /**
     * The actor each task is assigned to, keyed by task id; a task nobody holds, or an inbox holds, is left out.
     *
     * @param  list<Task>  $tasks
     * @return array<string, ActorReference>
     */
    public function holdersOf(array $tasks): array
    {
        $taskIds = array_map(fn (Task $task) => $task->id, $tasks);
        $assignments = $this->record->forRecords(Task::linkType(), $taskIds)->many()->resolve();
        $holders = [];

        foreach ($assignments as $assignment) {
            $holders = [
                ...$holders,
                ...self::actorHolding($assignment->toAssignment),
            ];
        }

        return $holders;
    }

    /**
     * The actor the task is assigned to, when an actor holds it.
     *
     * @return Option<ActorReference>
     */
    public function holderOf(Task $task): Option
    {
        $holders = $this->holdersOf([$task]);

        if (! array_key_exists($task->id, $holders)) {
            return None::create();
        }

        return new Some($holders[$task->id]);
    }

    /**
     * The actor holding the assignment, keyed by its task's id; none when an inbox holds it.
     *
     * @return array<string, ActorReference>
     */
    private static function actorHolding(Assignment $assignment): array
    {
        $holder = $assignment->holder();

        if ($holder->type === Inbox::ASSIGNEE_TYPE) {
            return [];
        }

        return [$assignment->record->id => ActorReference::fromStored($holder->type, $holder->id)];
    }
}
