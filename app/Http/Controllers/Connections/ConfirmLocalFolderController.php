<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Pages\Projects\Resolvers\InstallationIsLocalResolver;
use App\Http\Responses\PageActionResponses;
use App\Projects\Commands\AskProjectExport\AskProjectExportCommand;
use App\Projects\Project\ConnectFoundFolder;
use App\Projects\Project\LocalFolderSearch;
use App\Projects\Project\ProjectExportCatalogue;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final readonly class ConfirmLocalFolderController
{
    public function __construct(
        private InstallationIsLocalResolver $installation,
        private LocalFolderSearch $search,
        private ProjectExportCatalogue $exports,
        private Dispatcher $jobs,
        private PageActionResponses $responses,
    ) {}

    #[Dispatches(AskProjectExportCommand::class)]
    public function __invoke(Request $request, CommandBus $commands): RedirectResponse
    {
        abort_unless($this->installation->resolve(), 403);

        $request->validate(['id' => ['required', 'ulid'], 'path' => ['required', 'string', 'max:1000']]);
        $path = $request->string('path')->value();

        if (! $this->search->permits($request->string('id')->value(), $path)) {
            throw ValidationException::withMessages(['path' => 'Choose a folder from the current search.']);
        }

        $id = $this->exports->freeIdFor($path);
        $commands->run(new AskProjectExportCommand($id, $path));
        $this->jobs->dispatch(new ConnectFoundFolder($id, basename($path)));

        return $this->responses->backWith('linkedFolderId', $id);
    }
}
