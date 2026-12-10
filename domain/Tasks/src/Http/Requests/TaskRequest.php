<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TasksStore;

/**
 * The request of a page about one task.
 */
final class TaskRequest extends RecordRequest
{
    protected const string PARAMETER = 'task';

    /**
     * The task the address names; not found when it does not exist.
     */
    public function record(): Task
    {
        return $this->store(TasksStore::class)->findOrFail($this->recordId());
    }
}
