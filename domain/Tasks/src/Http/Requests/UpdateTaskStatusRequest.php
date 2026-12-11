<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TasksStore;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

/**
 * The request that moves a task to another status: the task the address names, its new status and, when it ends,
 * what came of it.
 */
final class UpdateTaskStatusRequest extends RecordRequest
{
    /**
     * The rules the fields follow.
     *
     * @return array<string, list<string|Enum>>
     */
    public function rules(): array
    {
        $status = Rule::enum(TaskStatus::class);

        return [
            'status' => ['required', $status],
            'outcome' => ['required_if:status,completed,cancelled', 'string'],
        ];
    }

    /**
     * The update the request asks for: the new status, with what came of the task when it ends.
     */
    public function update(): UpdateTaskData
    {
        return UpdateTaskData::from($this->validated());
    }

    /**
     * The task the address names; not found when it does not exist.
     */
    public function record(): Task
    {
        return $this->store(TasksStore::class)->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the task's id.
     */
    protected function routeParameter(): string
    {
        return 'task';
    }
}
