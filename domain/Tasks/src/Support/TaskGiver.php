<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use Domain\Tasks\Concerns\HandsTaskOver;
use Domain\Tasks\Enums\TaskNews;
use Domain\Tasks\Jobs\NotifyTaskChange;
use Domain\Tasks\Jobs\TellWorkerOfComments;
use Domain\Tasks\Jobs\TellWorkersOfComments;
use Domain\Tasks\Jobs\WithdrawTaskNotice;
use Domain\Tasks\Jobs\WithdrawTaskNotices;
use Domain\Tasks\Models\Task;
use Generator;

/**
 * Gives tasks to a user, an agent or anyone, with one notice to an agent that gets them, however many they are.
 */
final readonly class TaskGiver
{
    use HandsTaskOver;

    public function __construct(private TaskAccess $access, private TaskReceivers $receivers) {}

    /**
     * Gives the tasks to who was named; a task that is with it already stays as it is.
     *
     * @param  list<Task>  $tasks
     * @param  string  $name  who gets them, such as the id of an agent, or anyone
     * @param  Actor  $giver
     * @return Generator<int, NotifyTaskChange|TellWorkerOfComments|TellWorkersOfComments|WithdrawTaskNotice|WithdrawTaskNotices, mixed, void>
     */
    public function give(array $tasks, string $name, Actor $giver): Generator
    {
        foreach ($tasks as $task) {
            $this->access->assertMayGive($giver, $task);
        }

        $receiver = $this->receivers->named($name);
        $changed = collect($tasks)->reject(static fn (Task $task): bool => $task->isWith($receiver));

        if ($changed->isEmpty()) {
            return;
        }

        foreach ($receiver as $holder) {
            $this->receivers->assertMayGet($holder, $giver);
        }

        $source = new Some($giver);
        $given = [];
        $followUps = new TaskFollowUps();

        foreach ($changed as $task) {
            $this->handOverWith($followUps, $task, $receiver, $source);

            $given[] = $task->id;
        }

        yield from $followUps->jobs();

        foreach ($receiver as $holder) {
            yield from NotifyTaskChange::forTasks($given, $holder->actorId(), $giver->actorId(), TaskNews::Given);
        }
    }
}
