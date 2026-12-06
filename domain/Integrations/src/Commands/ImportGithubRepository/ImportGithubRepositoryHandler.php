<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ImportGithubRepository;

use App\Bus\Attributes\AtomicChildren;
use App\Projects\Commands\RequestManagedProjectExport\RequestManagedProjectExportCommand;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Exceptions\IntegrationNotConnected;
use Domain\Integrations\Jobs\CloneGithubRepository;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Resolvers\GithubImportResolver;
use Domain\Integrations\Support\GithubRepositories;
use Generator;
use Illuminate\Contracts\Bus\Dispatcher;

#[AtomicChildren('the clone is asked for only with the managed folder it is cloned into')]
final readonly class ImportGithubRepositoryHandler extends IntegrationCommandHandler
{
    public function __construct(
        private Dispatcher $jobs,
        private GithubRepositories $repositories,
        #[Resolver]
        private GithubImportResolver $githubImportResolver,
    ) {}

    /**
     * @return Generator<int, RequestManagedProjectExportCommand, string, string>
     *
     * @throws IntegrationNotConnected when no GitHub account is connected
     */
    public function handle(ImportGithubRepositoryCommand $command): Generator
    {
        $owner = $command->dispatchedBy();
        $this->repositories->connectedAccountOf($owner);
        $latestForRepository = $this->githubImportResolver->latestForRepository($owner, $command->repositoryId);
        $previous = $latestForRepository->optional()->resolve();
        $refused = $previous->filter(static fn (GithubImport $import) => $import->wasRefusedByGithub());

        if ($refused->isDefined()) {
            $exportId = $refused->get()->export_id;
        } else {
            $name = 'clone-'.basename($command->fullName);
            $exportId = yield new RequestManagedProjectExportCommand($name);
        }

        $import = GithubImport::create($owner, $command->repositoryId, $command->fullName, $exportId);
        $this->jobs->dispatch(new CloneGithubRepository($import->id));

        return $import->id;
    }
}
