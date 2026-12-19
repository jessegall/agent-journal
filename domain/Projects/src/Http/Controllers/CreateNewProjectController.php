<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Http\Requests\CreateNewProjectRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Creates a new project with its own Git repository and goes on to the step after it.
 */
final readonly class CreateNewProjectController
{
    public function __construct(
        private CommandBus $commands,
        private Redirector $redirect,
    ) {}

    /**
     * Creates the project of the name given, or goes back with why it could not be.
     */
    public function __invoke(CreateNewProjectRequest $request): RedirectResponse
    {
        $project = $this->commands->dispatch(new CreateProjectCommand($request->projectData()));

        return $this->redirect->to($request->nextAddressFor($project->id));
    }
}
