<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Data\SetupProjectData;
use Domain\Projects\Http\Requests\StartLocalProjectRequest;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\RedirectResponse;

/**
 * Makes the project the command way connects and goes on to the address the form names, to show its command.
 */
final readonly class StartLocalProjectSetupController
{
    public function __construct(
        private CommandBus $commands,
    ) {}

    /**
     * Shows the command to run in the folder of the project the setup connects: the one whose command still works, or
     * else a new one, which waits on a link as it has no folder yet.
     */
    public function __invoke(StartLocalProjectRequest $request): RedirectResponse
    {
        $session = $request->session();

        foreach (SetupProjectData::findUnlinked($session) as $unfinished) {
            if ($unfinished->linkCommand()->isDefined()) {
                return $request->redirectToNext();
            }

            $this->commands->dispatch(new DeleteProjectCommand($unfinished->id, DeleteProjectData::new()));
        }

        $this->startProjectIn($session);

        return $request->redirectToNext();
    }

    /**
     * Makes a project without a folder and keeps it in the session for the next steps.
     */
    private function startProjectIn(Session $session): void
    {
        $data = CreateProjectData::new(__('projects.setup.new_project_name'));
        $project = $this->commands->dispatch(new CreateProjectCommand($data));

        SetupProjectData::from(['projectId' => $project->id])->keepIn($session);
    }
}
