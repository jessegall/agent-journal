<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Resolvers\Connections\ConfirmedFolderPathResolver;
use App\Http\Responses\PageActionResponses;
use App\Installation\Contracts\AppContext;
use App\Projects\Commands\RequestProjectExport\RequestProjectExportCommand;
use App\Projects\Project\ConnectFoundFolder;
use App\Projects\Project\ProjectExportCatalogue;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Http\RedirectResponse;

final readonly class ConfirmLocalFolderController
{
    public function __construct(
        private AppContext $installation,
        private ProjectExportCatalogue $exports,
        private Dispatcher $jobs,
        private PageActionResponses $responses,
    ) {}

    #[Dispatches(RequestProjectExportCommand::class)]
    public function __invoke(ConfirmedFolderPathResolver $folderPath, CommandBus $commands): RedirectResponse
    {
        abort_if($this->installation->isHosted(), 403);

        $path = $folderPath->resolve();
        $id = $this->exports->freeIdFor($path);
        $commands->run(new RequestProjectExportCommand($id, $path));
        $this->jobs->dispatch(new ConnectFoundFolder($id, basename($path)));

        return $this->responses->backWith('linkedFolderId', $id);
    }
}
