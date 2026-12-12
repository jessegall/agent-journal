<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Data\CreateRepositoryImportData;
use Domain\Integrations\Data\SetupGithubData;
use Domain\Integrations\Exceptions\RepositoryImportRefused;
use Domain\Integrations\Http\Requests\SetupRepositoryRequest;
use Domain\Integrations\Resources\RepositoryImportResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Starts the import of the repository the setup's picker chose, and shows it connecting.
 */
final readonly class CreateRepositoryImportSetupController
{
    public function __construct(
        private CurrentActor $current,
        private CommandBus $commands,
        private PageActionResponder $responder,
        private Redirector $redirect,
    ) {}

    /**
     * Creates the import with the setup's account, or goes back with why the repository could not be read.
     */
    public function __invoke(SetupRepositoryRequest $request): RedirectResponse
    {
        $setupGithub = SetupGithubData::fromSession($request->session())->getOrCall(static fn (): never => abort(404));

        try {
            $import = $this->createImport($setupGithub->accountId, $request->repository());
        } catch (RepositoryImportRefused $refusal) {
            return $this->responder->backWithError('repository', $refusal->getMessage());
        }

        $setupGithub->withImport($import->id)->keepIn($request->session());

        return $this->redirect->route('setup.github.connecting');
    }

    /**
     * Creates the import of the repository with the account.
     */
    private function createImport(string $accountId, string $repository): RepositoryImportResource
    {
        $authenticatedActorId = $this->current->actor()->getKey();
        $data = CreateRepositoryImportData::from(['repository' => $repository]);

        $command = new CreateRepositoryImportCommand($authenticatedActorId, $accountId, $data);

        return $this->commands->dispatch($command);
    }
}
