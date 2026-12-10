<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Http\Requests\CreateTaskRequest;
use Domain\Tasks\TasksStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Creates a task as the current actor from the page's creation dialog.
 */
final readonly class CreateTaskController
{
    public function __construct(
        private TasksStore $tasks,
        private CurrentActor $current,
        private Redirector $redirect,
    ) {}

    /**
     * Creates the task and goes back to the page.
     */
    public function __invoke(CreateTaskRequest $request): RedirectResponse
    {
        $data = new CreateTaskData($request->title(), $request->brief());
        $this->tasks->create($this->current->actor(), $data);

        return $this->redirect->back();
    }
}
