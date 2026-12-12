<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\CommandBus;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\SetupProjectData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;

final readonly class StartLocalProjectSetupController
{
    /**
     * The name a project made by the setup has until its folder names it.
     */
    private const string NEW_PROJECT_NAME = 'New project';

    public function __construct(
        private CurrentActor $current,
        private CommandBus $commands,
        private Redirector $redirect,
    ) {}

    /**
     * Makes the project the setup connects, which waits on a link as it has no folder yet, and shows the command to run
     * in its folder.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $data = CreateProjectData::from(['name' => self::NEW_PROJECT_NAME, 'folder' => '']);
        $project = $this->commands->dispatch(new CreateProjectCommand($this->current->actor()->getKey(), $data));
        $setupProject = SetupProjectData::from(['projectId' => $project->id]);
        $setupProject->keepIn($request->session());

        return $this->redirect->route('setup.local');
    }
}
