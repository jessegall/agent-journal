<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Data\SetupProjectData;
use Domain\Projects\Http\Requests\SetupConnectLocalDestroyRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Withdraws the project the command way was connecting, so its command stops working, and goes back to the page.
 */
final readonly class CancelLocalProjectSetupController
{
    public function __construct(
        private CommandBus $commands,
        private PageActionResponder $responder,
    ) {}

    /**
     * Deletes the project that still waits on its folder and forgets it; one whose folder is linked by now stays.
     */
    public function __invoke(SetupConnectLocalDestroyRequest $request): RedirectResponse
    {
        $session = $request->session();

        foreach (SetupProjectData::findUnlinked($session) as $project) {
            $this->commands->dispatch(new DeleteProjectCommand($project->id, DeleteProjectData::new()));
        }

        SetupProjectData::forgetIn($session);

        return $this->responder->back();
    }
}
