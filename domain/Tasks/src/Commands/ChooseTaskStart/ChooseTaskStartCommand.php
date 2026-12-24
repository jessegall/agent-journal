<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ChooseTaskStart;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Tasks\Commands\TaskCommand;
use Domain\Tasks\Enums\TaskStart;
use Domain\Tasks\Models\Task;

/**
 * Chooses whether the journal starts an open task by itself or leaves that to somebody.
 *
 * @extends TaskCommand<null>
 */
#[InternalCommand]
final readonly class ChooseTaskStartCommand extends TaskCommand
{
    public function __construct(
        #[Target(Task::class)]
        public string $taskId,
        public TaskStart $start,
    ) {}
}
