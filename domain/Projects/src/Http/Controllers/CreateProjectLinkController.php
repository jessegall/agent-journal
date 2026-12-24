<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Projects\Commands\CreateProjectLink\CreateProjectLinkCommand;
use Domain\Projects\Http\Requests\ProjectLinkRequest;
use Domain\Projects\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Inertia\ResponseFactory;

/**
 * Makes the project's link line from its page, the line the user runs in the folder to link.
 */
#[Policy(Project::class, Authorize::Update)]
final readonly class CreateProjectLinkController
{
    /**
     * The flash key the frame shows as a toast.
     */
    private const string NOTICE = 'notice';

    public function __construct(
        private CommandBus $commands,
        private Redirector $redirect,
        private ResponseFactory $inertia,
    ) {}

    /**
     * Gives the project a link waiting on a new code and goes back to its page, which shows the line.
     */
    public function __invoke(ProjectLinkRequest $request): RedirectResponse
    {
        $project = $this->commands->dispatch(new CreateProjectLinkCommand($request->recordId()));

        $this->inertia->flash(self::NOTICE, $project->linkLineNotice());

        return $this->redirect->back();
    }
}
