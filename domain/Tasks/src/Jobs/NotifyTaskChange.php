<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\States\Commands\ListenEvent\ListenEventCommand;
use Domain\Tasks\Enums\TaskNews;
use Domain\Tasks\Events\TaskNewsReported;

/**
 * Reports a committed task assignment, return or move to the holder's stack.
 */
final readonly class NotifyTaskChange implements Job
{
    public function __construct(
        public string $taskId,
        public string $holderId,
        public string $causerId,
        public TaskNews $news,
    ) {}

    /**
     * Delivers the facts of the task change to the holder's states.
     */
    public function handle(CommandBus $commands): void
    {
        $event = new TaskNewsReported($this->taskId, $this->holderId, $this->causerId, $this->news);

        $commands->dispatch(new ListenEventCommand($this->holderId, $event));
    }
}
