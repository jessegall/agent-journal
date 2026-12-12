<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\CommandBus;
use App\Engine\SystemBridge\Exceptions\FolderRefused;
use App\Engine\SystemBridge\Exceptions\SystemBridgeUnreachable;
use App\Engine\SystemBridge\SystemBridge;
use App\Http\Responses\PageActionResponder;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Http\Requests\ConnectFolderRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Connects the folder the picker chose as the setup's project, named after the folder, and shows the projects
 * connected; refuses a folder the system bridge cannot show.
 */
final readonly class ConnectFolderSetupController
{
    public function __construct(
        private CurrentActor $current,
        private CommandBus $commands,
        private SystemBridge $bridge,
        private PageActionResponder $responder,
        private Redirector $redirect,
    ) {}

    /**
     * Creates the project in the folder, or goes back with why the folder could not be connected.
     */
    public function __invoke(ConnectFolderRequest $request): RedirectResponse
    {
        $folder = $request->folder();

        try {
            $this->assertShown($folder);
        } catch (FolderRefused|SystemBridgeUnreachable $refusal) {
            return $this->responder->backWithError('folder', $refusal->getMessage());
        }

        $data = CreateProjectData::from(['name' => basename($folder), 'folder' => $folder]);
        $this->commands->dispatch(new CreateProjectCommand($this->current->actor()->getKey(), $data));

        return $this->redirect->route('setup.connected');
    }

    /**
     * Refuses a folder the bridge does not show in its parent folder.
     */
    private function assertShown(string $folder): void
    {
        $siblings = $this->bridge->foldersIn(dirname($folder));

        if (! in_array($folder, $siblings, true)) {
            throw FolderRefused::forPath($folder);
        }
    }
}
