<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Engine\Bus\CommandBus;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\SetupProjectData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;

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
    public function __invoke(Request $request): RedirectResponse
    {
        $data = CreateProjectData::from([
            'name' => __('projects.controllers.start_local_setup.new_project_name'),
            'folder' => '',
        ]);

        $project = $this->commands->dispatch(new CreateProjectCommand($data));
        $setupProject = SetupProjectData::from(['projectId' => $project->id]);

        $setupProject->keepIn($request->session());

        return $this->redirect->route('setup.connect.local');
    }
}
