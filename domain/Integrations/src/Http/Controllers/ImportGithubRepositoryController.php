<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Responses\PageActionResponder;
use Domain\Integrations\Commands\ImportGithubRepository\ImportGithubRepositoryCommand;
use Domain\Integrations\Http\Requests\ImportGithubRepositoryRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Adds a project from the repository the owner picked: the clone starts once the journal holds its folder.
 *
 * @deprecated
 */
final readonly class ImportGithubRepositoryController
{
    #[DispatchesCommand(ImportGithubRepositoryCommand::class)]
    public function __invoke(
        ImportGithubRepositoryRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $fullName = $request->fullName();
        $commands->run(new ImportGithubRepositoryCommand($request->repositoryId(), $fullName));

        return $responses->backWithNotice("Cloning {$fullName}: it shows in Projects once it is ready");
    }
}
