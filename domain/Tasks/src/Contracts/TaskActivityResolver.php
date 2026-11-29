<?php

declare(strict_types=1);

namespace Domain\Tasks\Contracts;

use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Values\TaskHistoryPage;
use Domain\Tasks\Values\TaskLogPage;
use Domain\Tasks\Values\TaskProofPage;

/**
 * Reads a task's activity for whoever may read the task, a bounded page at a time: the newest log lines, the lines
 * before or after a sequence, its history before a sequence, and its proofs after one.
 */
interface TaskActivityResolver
{
    /**
     * @throws TaskMissing
     */
    public function newestLog(string $taskId, int $limit): TaskLogPage;

    /**
     * @throws TaskMissing
     */
    public function logBefore(string $taskId, int $sequence, int $limit): TaskLogPage;

    /**
     * @throws TaskMissing
     */
    public function logAfter(string $taskId, int $sequence, int $limit): TaskLogPage;

    /**
     * @throws TaskMissing
     */
    public function historyOf(string $taskId, int|null $beforeSequence, int $limit): TaskHistoryPage;

    /**
     * @throws TaskMissing
     */
    public function proofsOf(string $taskId, string|null $afterId, int $limit): TaskProofPage;
}
