<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Support;

use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;

/**
 * Seeds a task of the signed-in actor.
 */
trait SeedsTasks
{
    /**
     * A new task.
     */
    private function task(): TaskResource
    {
        $this->actor();

        return $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.')));
    }
}
