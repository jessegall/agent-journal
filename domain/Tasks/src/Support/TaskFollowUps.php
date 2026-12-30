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
            yield count($taskIds) === 1
                ? new WithdrawTaskNotice($taskIds[0], $holderId)
                : new WithdrawTaskNotices($holderId, $taskIds);
        }

        if ($this->handedIds !== []) {
            yield count($this->handedIds) === 1
                ? new TellWorkerOfComments($this->handedIds[0])
                : new TellWorkersOfComments($this->handedIds);
        }
    }
}
