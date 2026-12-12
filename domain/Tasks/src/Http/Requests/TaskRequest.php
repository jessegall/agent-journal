<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Tasks\Models\Task;
use Override;

/**
 * The request of a page about one task.
 */
final class TaskRequest extends RecordRequest
{
    /**
     * The task the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): Task
    {
        return Task::query()->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the task's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'task';
    }
}
