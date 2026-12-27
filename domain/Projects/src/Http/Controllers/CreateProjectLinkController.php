<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Projects\Commands\CreateProjectLink\CreateProjectLinkCommand;
use Domain\Projects\Http\Requests\ProjectLinkRequest;
use Domain\Projects\Models\Project;
use Illuminate\Http\RedirectResponse;

/**
 * Makes the project's link line from its page, the line the user runs in the folder to link.
 */
#[Policy(Project::class, Authorize::Update)]
final readonly class CreateProjectLinkController
{
    public function __construct(
        private CommandBus $commands,
        private PageActionResponder $responder,
    ) {}

    /**
     * Gives the project a link waiting on a new code and goes back to its page, which shows the line.
     */
    public function __invoke(ProjectLinkRequest $request): RedirectResponse
    {
        $project = $this->commands->dispatch(new CreateProjectLinkCommand($request->recordId()));

        return $this->responder->backWithNotice($project->linkLineNotice());
    }
}
