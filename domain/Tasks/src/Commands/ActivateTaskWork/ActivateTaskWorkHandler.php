<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ActivateTaskWork;

use App\States\CallerStackTargets;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Events\TaskWorkAccepted;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * The task's working frame becomes the caller's active work; a user has no stack and changes none.
 */
final readonly class ActivateTaskWorkHandler extends TaskCommandHandler
{
    public function __construct(
        private CallerStackTargets $targets,
        private Dispatcher $events,
    ) {}

    public function handle(ActivateTaskWorkCommand $command): void
    {
        foreach ($this->targets->ofCaller() as $target) {
            $this->events->dispatch(new TaskWorkAccepted($target, $command->taskId));
        }
    }
}
