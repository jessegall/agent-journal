<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ImportGithubRepository;

use App\Actors\ActorReference;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Child;
use App\Projects\Commands\RequestManagedProjectExport\RequestManagedProjectExportCommand;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Exceptions\IntegrationNotConnected;
use Domain\Integrations\Jobs\CloneGithubRepository;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Resolvers\GithubImportResolver;
use Domain\Integrations\Support\GithubRepositoryReader;
use Generator;
use Illuminate\Contracts\Bus\Dispatcher;

#[AtomicChildren('the clone is asked for only with the managed folder it is cloned into')]
final readonly class ImportGithubRepositoryHandler extends IntegrationCommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private GithubImportResolver $import,

        // ----------[ Dependencies ]----------

        private Dispatcher $jobs,
        private GithubRepositoryReader $repositories,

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

        $exportId = yield from $this->exportIdFor($owner, $command);

        $import = GithubImport::create($owner, $command->repositoryId, $command->fullName, $exportId);
        $this->jobs->dispatch(new CloneGithubRepository($import->id));

        return $import->id;
    }

    /**
     * The folder the clone goes to: the one GitHub refused last time for this repository, or a new managed one.
     *
     * @return Generator<int, RequestManagedProjectExportCommand, string, string>
     */
    private function exportIdFor(ActorReference $owner, ImportGithubRepositoryCommand $command): Generator
    {
        $latestForRepository = $this->import->latestForRepository($owner, $command->repositoryId);
        $previous = $latestForRepository->optional()->resolve();
        $refused = $previous->filter(static fn (GithubImport $import) => $import->wasRefusedByGithub());

        if ($refused->isDefined()) {
            return $refused->get()->export_id;
        }

        $name = 'clone-'.basename($command->fullName);

        return (yield from Child::run(new RequestManagedProjectExportCommand($name)))->get();
    }
}
