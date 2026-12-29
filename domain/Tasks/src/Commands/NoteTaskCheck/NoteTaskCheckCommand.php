<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\NoteTaskCheck;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Tasks\Commands\TaskCommand;
use Domain\Tasks\Models\Task;

/**
 * Notes why the check command of a blocked task could not run, or that it ran.
 *
 * @extends TaskCommand<null>
 */
final readonly class NoteTaskCheckCommand extends TaskCommand
{
    /**
     * @param  string  $taskId
     * @param  string  $waitId
     * @param  bool  $needsUser
     * @param  Option<string>  $problem  none when the command ran
     */
    public function __construct(
        #[Target(Task::class)]
        public string $taskId,
        public string $waitId,
        public bool $needsUser = false,
        public Option $problem = new None(),
    ) {}
}
