<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Connections\ImportPrivateProjectRequest;
use App\Http\Responses\PageActionAnswers;
use App\Projects\Commands\ImportPrivateProject\ImportPrivateProjectCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Loads a repository through the owner's account into a hosted project and returns with the import's id flashed.
 */
final readonly class ImportPrivateProjectController
{
    #[Dispatches(ImportPrivateProjectCommand::class)]
    public function __invoke(
        ImportPrivateProjectRequest $request,
        CommandBus $commands,
        PageActionAnswers $answers,
    ): RedirectResponse {
        return $answers->backWith(ImportProjectController::PROJECT_IMPORT, $commands->run($request->command()));
    }
}
