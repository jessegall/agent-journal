<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\States\StartPayloads;

use App\States\Contracts\StartPayload;
use Domain\Tasks\Models\Task;

/**
 * The work of one task run an agent takes up: the task, on the run it is on.
 *
 * @deprecated
 */
final readonly class TaskWorkStart implements StartPayload
{
    public function __construct(public Task $task) {}
}
