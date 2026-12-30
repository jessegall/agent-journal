<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Options\Option;
use Domain\Tasks\Jobs\TellWorkerOfComments;
use Domain\Tasks\Jobs\TellWorkersOfComments;
use Domain\Tasks\Jobs\WithdrawTaskNotice;
use Domain\Tasks\Jobs\WithdrawTaskNotices;
use Generator;

/**
 * Gathers what has to follow tasks that change hands, and gives it as one job for all of them.
 */
final class TaskFollowUps
{
    /**
     * The tasks whose notice is taken back, by the actor who had them.
     *
     * @var array<string, list<string>>
     */
    private array $withdrawnIds = [];

    /**
     * The tasks whose comments the new holder is told of.
     *
     * @var list<string>
     */
    private array $handedIds = [];

    /**
     * Adds a notice to take back.
     *
     * @param  Option<WithdrawTaskNotice>  $withdrawal
     */
    public function withdraw(Option $withdrawal): void
    {
        foreach ($withdrawal as $notice) {
            $this->withdrawnIds[$notice->holderId][] = $notice->taskId;
        }
    }

    /**
     * Adds a task that got a new holder.
     */
    public function handed(string $taskId): void
    {
        $this->handedIds[] = $taskId;
    }

    /**
     * The jobs for all that was gathered; a single task gets the job for one.
     *
     * @return Generator<int, TellWorkerOfComments|TellWorkersOfComments|WithdrawTaskNotice|WithdrawTaskNotices>
     */
    public function jobs(): Generator
    {
        foreach ($this->withdrawnIds as $holderId => $taskIds) {
            yield $this->withdrawalNotice($taskIds, $holderId);
        }

        if ($this->handedIds !== []) {
            yield $this->commentNotice();
        }
    }

    /**
     * The notice of the comments on the tasks.
     */
    private function commentNotice(): TellWorkerOfComments|TellWorkersOfComments
    {
        if (count($this->handedIds) === 1) {
            return new TellWorkerOfComments($this->handedIds[0]);
        }

        return new TellWorkersOfComments($this->handedIds);
    }

    /**
     * The notice of the cancelled tasks.
     *
     * @param  list<string>  $taskIds
     * @param  string  $holderId
     * @return WithdrawTaskNotice|WithdrawTaskNotices
     */
    private function withdrawalNotice(array $taskIds, string $holderId): WithdrawTaskNotice|WithdrawTaskNotices
    {
        if (count($taskIds) === 1) {
            return new WithdrawTaskNotice($taskIds[0], $holderId);
        }

        return new WithdrawTaskNotices($holderId, $taskIds);
    }
}
