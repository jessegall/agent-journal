<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Data\CreateRepositoryImportData;
use Domain\Integrations\Data\SetupGithubData;
use Domain\Integrations\Http\Requests\ConfirmRepositoryRequest;
use Domain\Integrations\Http\Resolvers\SetupGithubAccountResolver;
use Domain\Integrations\Resources\RepositoryImportResource;
use Illuminate\Http\RedirectResponse;

/**
 * Starts the import of the repository chosen in the setup, whose access a worker checks, and goes on to the address
 * the form names.
 */
final readonly class CreateRepositoryImportSetupController
{
    public function __construct(
        private CommandBus $commands,
        private SetupGithubAccountResolver $setup,
    ) {}

    /**
     * Creates the import with the setup's account, or goes back with why the repository could not be read.
     */
    public function __invoke(ConfirmRepositoryRequest $request): RedirectResponse
    {
        $accountId = $this->setup->connectedAccount()->id;
        $import = $this->createImport($accountId, $request);

        SetupGithubData::from(['accountId' => $accountId])->withImport($import->id)->keepIn($request->session());

        return $request->redirectToNext();
    }

    /**
     * Creates the import of the repository with the account.
     */
    private function createImport(string $accountId, ConfirmRepositoryRequest $request): RepositoryImportResource
    {
        $data = CreateRepositoryImportData::new($request->repository());

        $command = new CreateRepositoryImportCommand($accountId, $data);

        return $this->commands->dispatch($command);
    }
}
