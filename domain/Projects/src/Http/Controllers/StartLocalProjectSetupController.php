<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Engine\Bus\CommandBus;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\SetupProjectData;
use Domain\Projects\Http\Requests\StartLocalProjectRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Makes the project the command way connects and goes on to the address the form names, to show its command.
 */
final readonly class StartLocalProjectSetupController
{
    public function __construct(
        private CommandBus $commands,
        private Redirector $redirect,
    ) {}

    /**
     * Makes the project the setup connects, which waits on a link as it has no folder yet, and shows the command to run
     * in its folder.
     */
    public function __invoke(StartLocalProjectRequest $request): RedirectResponse
    {
        $data = CreateProjectData::from([
            'name' => __('projects.controllers.start_local_setup.new_project_name'),
            'folder' => '',
            'startsChat' => $request->startsChat(),
        ]);

        $project = $this->commands->dispatch(new CreateProjectCommand($data));
        $setupProject = SetupProjectData::from(['projectId' => $project->id]);

        $setupProject->keepIn($request->session());

        return $this->redirect->to($request->nextAddress());
    }
}
