<?php

declare(strict_types=1);

namespace Domain\Tasks\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Tasks\Models\Task;

/**
 * A task that goes to an agent on a model.
 */
final class ModelAssignment extends JournalDto
{
    /**
     * @param  Task  $task
     * @param  DriverModel  $model
     * @param  Option<string>  $holder  the agent's name; none for one a dispatch is about to start
     */
    public function __construct(
        public readonly Task $task,
        public readonly DriverModel $model,
        public readonly Option $holder = new None(),
    ) {}
}
