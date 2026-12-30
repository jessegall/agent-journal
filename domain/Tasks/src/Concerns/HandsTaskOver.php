<?php

declare(strict_types=1);

namespace Domain\Tasks\Concerns;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Tasks\Jobs\TellWorkerOfComments;
use Domain\Tasks\Jobs\TellWorkersOfComments;
use Domain\Tasks\Jobs\WithdrawTaskNotice;
use Domain\Tasks\Jobs\WithdrawTaskNotices;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskFollowUps;
use Generator;

/**
 * Hands a task to its new holder, with what has to follow.
 */
trait HandsTaskOver
{
    /**
     * Hands the task over, takes back what its previous holder was still to be told of it, and shows the new one its
     * comments.
     *
     * @param  Task  $task
     * @param  Option<Actor>  $receiver  none to leave it to anyone
     * @param  Option<Actor>  $giver  who gives it; none when the journal does
     * @return Generator<int, TellWorkerOfComments|TellWorkersOfComments|WithdrawTaskNotice|WithdrawTaskNotices>
     */
    private function handOver(Task $task, Option $receiver = new None(), Option $giver = new None()): Generator
    {
        $followUps = new TaskFollowUps();

        $this->handOverWith($followUps, $task, $receiver, $giver);

        yield from $followUps->jobs();
    }

    /**
     * Hands the task over and gathers what has to follow, for a caller that hands over several.
     *
     * @param  TaskFollowUps  $followUps
     * @param  Task  $task
     * @param  Option<Actor>  $receiver  none to leave it to anyone
     * @param  Option<Actor>  $giver  who gives it; none when the journal does
     */
    private function handOverWith(
        TaskFollowUps $followUps,
        Task $task,
        Option $receiver = new None(),
        Option $giver = new None(),
    ): void {
        $previousHolderId = $task->handTo($receiver, $giver);

        $followUps->withdraw(WithdrawTaskNotice::forHolder($task->id, $previousHolderId));

        $followUps->handed($task->id);
    }
}
