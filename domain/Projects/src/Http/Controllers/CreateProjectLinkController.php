<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Projects\Http\Requests\ProjectRequest;
use Domain\Projects\ProjectsStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Inertia\ResponseFactory;

/**
 * Makes the project's link line from its page, the line the user runs in the folder to link.
 */
final readonly class CreateProjectLinkController
{
    /**
     * The flash key the frame shows as a toast.
     */
    private const string NOTICE = 'notice';

    public function __construct(
        private ProjectsStore $projects,
        private CurrentActor $current,
        private Redirector $redirect,
        private ResponseFactory $inertia,
    ) {}

    /**
     * Gives the project a link waiting on a new code and goes back to its page, which shows the line.
     */
    public function __invoke(ProjectRequest $request): RedirectResponse
    {
        $project = $this->projects->createLink($this->current->actor(), $request->recordId());
        $this->inertia->flash(self::NOTICE, $project->linkLineNotice());

        return $this->redirect->back();
    }
}
