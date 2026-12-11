<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Http\Requests\UpdateTaskStatusRequest;
use Domain\Tasks\TasksStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * The Start, Finish, Block and Cancel actions of a task's reader.
 */
final readonly class UpdateTaskStatusController
{
    public function __construct(
        private TasksStore $tasks,
        private CurrentActor $current,
        private Redirector $redirect,
    ) {}

    /**
     * Moves the task to the status the request names, with what came of it when it ends, and goes back to the page.
     */
    public function __invoke(UpdateTaskStatusRequest $request): RedirectResponse
    {
        $data = UpdateTaskData::from($request->validated());
        $this->tasks->update($this->current->actor(), $request->recordId(), $data);

        return $this->redirect->back();
    }
}
