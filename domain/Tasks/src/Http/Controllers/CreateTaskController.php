<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Http\Requests\CreateTaskRequest;
use Domain\Tasks\TasksStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Inertia\ResponseFactory;

/**
 * Creates a task as the current actor from the page's creation dialog.
 */
final readonly class CreateTaskController
{
    /**
     * The flash key the frame shows as a toast.
     */
    private const string NOTICE = 'notice';

    public function __construct(
        private TasksStore $tasks,
        private CurrentActor $current,
        private Redirector $redirect,
        private ResponseFactory $inertia,
    ) {}

    /**
     * Creates the task and goes back to the page.
     */
    public function __invoke(CreateTaskRequest $request): RedirectResponse
    {
        $data = new CreateTaskData($request->title(), $request->brief());
        $created = $this->tasks->create($this->current->actor(), $data);
        $this->inertia->flash(self::NOTICE, $created->createdNotice());

        return $this->redirect->back();
    }
}
