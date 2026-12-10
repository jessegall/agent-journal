<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Http\Requests\CreateProjectRequest;
use Domain\Projects\ProjectsStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Creates a project as the current actor from the page's creation dialog.
 */
final readonly class CreateProjectController
{
    public function __construct(
        private ProjectsStore $projects,
        private CurrentActor $current,
        private Redirector $redirect,
    ) {}

    /**
     * Creates the project and goes back to the page.
     */
    public function __invoke(CreateProjectRequest $request): RedirectResponse
    {
        $data = new CreateProjectData($request->name(), $request->folder());
        $this->projects->create($this->current->actor(), $data);

        return $this->redirect->back();
    }
}
