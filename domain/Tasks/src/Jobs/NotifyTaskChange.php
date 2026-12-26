<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenEvent\ListenEventCommand;
use Domain\Tasks\Enums\TaskNews;
use Domain\Tasks\Events\TaskNewsReported;

/**
 * Reports a committed task assignment, return or move to the holder's stack; tasks given in one go are one report.
 */
final readonly class NotifyTaskChange implements Job
{
    /**
     * @param  string  $taskId
     * @param  string  $holderId
     * @param  string  $causerId
     * @param  TaskNews  $news
     * @param  list<string>  $withTaskIds  the tasks that came along with it
     */
    public function __construct(
        public string $taskId,
        public string $holderId,
        public string $causerId,
        public TaskNews $news,
        public array $withTaskIds = [],
    ) {}

    /**
     * The one report of several tasks; none without a task.
     *
     * @param  list<string>  $taskIds
     * @param  string  $holderId
     * @param  string  $causerId
     * @param  TaskNews  $news
     * @return Option<self>
     */
    public static function forTasks(array $taskIds, string $holderId, string $causerId, TaskNews $news): Option
    {
        if ($taskIds === []) {
            return None::create();
        }

        $withTaskIds = array_slice($taskIds, 1);

        return Some::create(new self($taskIds[0], $holderId, $causerId, $news, $withTaskIds));
    }

    /**
     * Delivers the facts of the task change to the holder's states.
     */
    public function handle(CommandBus $commands): void
    {
        $event = new TaskNewsReported(
            $this->taskId,
            $this->holderId,
            $this->causerId,
            $this->news,
            $this->withTaskIds,
        );

        $commands->dispatch(new ListenEventCommand($this->holderId, $event));
    }
}
