<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use Carbon\CarbonImmutable;
use Domain\Tasks\Commands\MeetTaskWaits\MeetTaskWaitsCommand;
use Domain\Tasks\Support\Waits\TaskWaitTypes;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Meets a wait for a time, on the queue once that time has come.
 */
final class OpenTaskAtTime implements Job, ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $waitId, CarbonImmutable $at)
    {
        $this->delay($at);
    }

    /**
     * Meets the wait, when it is still there.
     */
    public function handle(CommandBus $commands): void
    {
        $line = __('tasks.waits.time_came');

        $commands->dispatch(new MeetTaskWaitsCommand(TaskWaitTypes::TIME, [$this->waitId], $line));
    }
}
