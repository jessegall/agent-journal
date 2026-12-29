<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\HandOutTasks;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Tasks\Commands\TaskCommand;

/**
 * Hands the free agents of a project their next tasks, after something made tasks of it ready.
 *
 * @extends TaskCommand<null>
 */
final readonly class HandOutTasksCommand extends TaskCommand
{
    /**
     * @param  Option<string>  $projectId  none for tasks of any project
     */
    public function __construct(public Option $projectId = new None()) {}
}
