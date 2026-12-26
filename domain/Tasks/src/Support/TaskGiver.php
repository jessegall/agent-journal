<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Tasks\Enums\TaskNews;
use Domain\Tasks\Jobs\NotifyTaskChange;
use Domain\Tasks\Jobs\TellWorkerOfComments;
use Domain\Tasks\Jobs\WithdrawTaskNotice;
use Domain\Tasks\Models\Task;
use Generator;

/**
 * Gives tasks to a user, an agent or anyone, with one notice to an agent that gets them, however many they are.
 */
final readonly class TaskGiver
{
    public function __construct(private TaskAccess $access, private TaskReceivers $receivers) {}

    /**
     * Gives the tasks to who was named; a task that is with it already stays as it is.
     *
     * @param  list<Task>  $tasks
     * @param  string  $name  who gets them, such as the id of an agent, or anyone
     * @param  Actor  $giver
     * @return Generator<int, NotifyTaskChange|TellWorkerOfComments|WithdrawTaskNotice, mixed, void>
     */
    public function give(array $tasks, string $name, Actor $giver): Generator
    {
        foreach ($tasks as $task) {
            $this->access->assertMayGive($giver, $task);
        }

        $receiver = $this->receivers->named($name);
        $given = [];

        foreach ($tasks as $task) {
            if ($task->isWith($receiver)) {
                continue;
            }

            yield from $this->handTo($receiver, $task, $giver);

            $given[] = $task->id;
        }

        foreach ($receiver as $holder) {
            yield from NotifyTaskChange::forTasks($given, $holder->actorId(), $giver->actorId(), TaskNews::Given);
        }
    }

    /**
     * Hands one task to the receiver, and takes back what its previous holder was still to be told of it.
     *
     * @param  Option<Actor>  $receiver
     * @param  Task  $task
     * @param  Actor  $giver
     * @return Generator<int, TellWorkerOfComments|WithdrawTaskNotice, mixed, void>
     */
    private function handTo(Option $receiver, Task $task, Actor $giver): Generator
    {
        foreach ($receiver as $holder) {
            $this->receivers->assertMayGet($holder, $giver);
        }

        $previousHolderId = $task->handTo($receiver, new Some($giver));

        yield from WithdrawTaskNotice::forHolder($task->id, $previousHolderId);
        yield new TellWorkerOfComments($task->id);
    }
}
