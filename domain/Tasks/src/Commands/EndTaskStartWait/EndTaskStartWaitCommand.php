<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\EndTaskStartWait;

use App\Bus\Attributes\HandledBy;
use Domain\Tasks\Enums\TaskStartWaitEnd;
use Domain\Tasks\TaskCommand;

/**
 * Ends a task's wait to start, for the reason given. Only abandoning, refreshing and recording a task's start wait
 * run it.
 *
 * @extends TaskCommand<null>
 */
#[HandledBy(EndTaskStartWaitHandler::class)]
final readonly class EndTaskStartWaitCommand extends TaskCommand
{
    public function __construct(public string $taskId, public string $waitId, public TaskStartWaitEnd $reason) {}
}
