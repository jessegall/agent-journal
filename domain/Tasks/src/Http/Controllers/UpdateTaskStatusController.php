<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Responses\PageActionResponder;
use Domain\Tasks\Http\Requests\UpdateTaskStatusRequest;
use Domain\Tasks\TasksStore;
use Illuminate\Http\RedirectResponse;

/**
 * The Start, Finish, Block and Cancel actions of a task's reader.
 */
final readonly class UpdateTaskStatusController
{
    public function __construct(
        private TasksStore $tasks,
        private CurrentActor $current,
        private PageActionResponder $responder,
    ) {}

    /**
     * Moves the task to the status the request names and goes back to the page, saying where the task stands.
     */
    public function __invoke(UpdateTaskStatusRequest $request): RedirectResponse
    {
        $updated = $this->tasks->update($this->current->actor(), $request->recordId(), $request->update());

        return $this->responder->backWithNotice($updated->statusNotice());
    }
}
