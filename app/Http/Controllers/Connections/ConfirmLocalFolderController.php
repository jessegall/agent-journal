<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Resolvers\Connections\ConfirmedFolderPathResolver;
use App\Http\Responses\PageActionResponses;
use App\Installation\Contracts\AppContext;
use App\Projects\Commands\ChooseProjectFolder\ChooseProjectFolderCommand;
use Illuminate\Http\RedirectResponse;

final readonly class ConfirmLocalFolderController
{
    public function __construct(private AppContext $installation, private PageActionResponses $responses) {}

    #[Dispatches(ChooseProjectFolderCommand::class)]
    public function __invoke(ConfirmedFolderPathResolver $folderPath, CommandBus $commands): RedirectResponse
    {
        abort_if($this->installation->isHosted(), 403);

        $exportId = $commands->run(new ChooseProjectFolderCommand($folderPath->resolve()));

        return $this->responses->backWith('linkedFolderId', $exportId);
    }
}
