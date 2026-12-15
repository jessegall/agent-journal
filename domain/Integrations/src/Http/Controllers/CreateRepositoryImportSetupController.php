<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\Bus\CommandBus;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Data\CreateRepositoryImportData;
use Domain\Integrations\Data\SetupGithubData;
use Domain\Integrations\Http\Requests\ConfirmRepositoryRequest;
use Domain\Integrations\Resources\RepositoryImportResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Starts the import of the repository the preview showed, and goes on to the address the form names to show it
 * connecting.
 */
final readonly class CreateRepositoryImportSetupController
{
    public function __construct(
        private CommandBus $commands,
        private Redirector $redirect,
    ) {}

    /**
     * Creates the import with the setup's account, or goes back with why the repository could not be read.
     */
    public function __invoke(ConfirmRepositoryRequest $request): RedirectResponse
    {
        $setupGithub = SetupGithubData::fromSession($request->session())->getOrCall(static fn (): never => abort(404));

        $import = $this->createImport($setupGithub->accountId, $request);

        $setupGithub->withImport($import->id)->keepIn($request->session());

        return $this->redirect->to($request->nextAddress());
    }

    /**
     * Creates the import of the repository's previewed commit with the account.
     */
    private function createImport(string $accountId, ConfirmRepositoryRequest $request): RepositoryImportResource
    {
        $data = CreateRepositoryImportData::from([
            'repository' => $request->repository(),
            'branch' => $request->branch(),
            'commit' => $request->commit(),
        ]);

        $command = new CreateRepositoryImportCommand($accountId, $data);

        return $this->commands->dispatch($command);
    }
}
