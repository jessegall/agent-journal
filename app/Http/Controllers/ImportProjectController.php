<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Connections\ImportProjectRequest;
use App\Http\Responses\PageActionAnswers;
use App\Projects\Commands\ImportProject\ImportProjectCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Loads a public Git repository into a hosted project and returns to Connections with the import's id flashed.
 */
final readonly class ImportProjectController
{
    /**
     * The flash key the window reads the import's id from.
     */
    public const string PROJECT_IMPORT = 'projectImportId';

    #[Dispatches(ImportProjectCommand::class)]
    public function __invoke(
        ImportProjectRequest $request,
        CommandBus $commands,
        PageActionAnswers $answers,
    ): RedirectResponse {
        return $answers->backWith(self::PROJECT_IMPORT, $commands->run($request->command()));
    }
}
