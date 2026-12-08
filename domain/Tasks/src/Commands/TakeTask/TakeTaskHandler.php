<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\TakeTask;

use App\Assignments\Contracts\AssignmentStorage;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Results\AfterCommit;
use App\Inboxes\Models\Inbox;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Assign\Assignment;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Events\TaskHeld;
use Domain\Tasks\Exceptions\TaskRunTaken;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;
use Generator;

/**
 * Assigns the task to the acting actor, keeps it when they hold it already, takes it from the inbox that holds it,
 * and says the task is held once that is saved.
 */
#[Atomic]
final readonly class TakeTaskHandler extends TaskCommandHandler
{
    use InteractsWithBus;

    /**
     * @param  TaskResolver<Task>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private TaskResolver $task,

        // ----------[ Dependencies ]----------

        private AssignmentStorage $store,

    ) {}

    /**
     * @return Generator<int, AfterCommit, mixed, void>
     *
     * @throws TaskRunTaken
     */
    public function handle(TakeTaskCommand $command): Generator
    {
        $task = $this->task->resolve();

        $actor = $command->actor();

        $recipient = AssigneeIdentity::ofActorReference($actor);
        $assignment = $this->taken($task, $recipient);

        yield $this->afterCommit(new TaskHeld(
            $task->id,
            $command->runNumber,
            $actor,
            $assignment->reference->id,
        ));
    }

    /**
     * The assignment of the task to the recipient: new when nobody holds it, kept when the recipient does, taken over
     * from the inbox that holds it; a task another actor holds is refused.
     *
     * @throws TaskRunTaken
     */
    private function taken(Task $task, AssigneeIdentity $recipient): Assignment
    {
        $record = $task->assignmentIdentity();
        $current = $this->store->lockCurrent($record);

        if ($current->isEmpty()) {
            return $this->store->assignIfUnassigned($record, $recipient);
        }

        $held = $current->get();

        if ($held->holder()->isSameAs($recipient)) {
            return $held;
        }

        if ($held->holder()->type !== Inbox::ASSIGNEE_TYPE) {
            throw TaskRunTaken::forTask($task);
        }

        return $this->store->replace($held, $recipient);
    }
}
