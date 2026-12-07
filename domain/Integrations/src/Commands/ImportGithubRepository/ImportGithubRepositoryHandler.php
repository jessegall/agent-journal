<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ImportGithubRepository;

use App\Actors\ActorReference;
use App\Bus\Attributes\Atomic;
use App\Bus\Child;
use App\Bus\Results\AfterCommit;
use App\Projects\Commands\RequestManagedProjectExport\RequestManagedProjectExportCommand;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\ActorScope;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Exceptions\IntegrationNotConnected;
use Domain\Integrations\Jobs\CloneGithubRepository;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Resolvers\GithubImportResolver;
use Domain\Integrations\Support\GithubRepositoryReader;
use Generator;
use PhpOption\Option;
use PhpOption\Some;

// ----------[ Scopes ]----------

#[Scoped(GithubImport::class, [
    new ActorScope('actor'),
    new PredicateScope('ofRepository', new Bind('repositoryId')),
    new PredicateScope('newestFirst'),
])]

// ----------[ Attributes ]----------

#[Atomic]

final readonly class ImportGithubRepositoryHandler extends IntegrationCommandHandler
{
    /**
     * @param  GithubImportResolver<Option<GithubImport>>  $import
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock]
        private GithubImportResolver $import,

        // ----------[ Dependencies ]----------

        private GithubRepositoryReader $repositories,

    ) {}

    /**
     * @return Generator<int, RequestManagedProjectExportCommand|AfterCommit, mixed, GithubImport>
     *
     * @throws IntegrationNotConnected when no GitHub account is connected
     */
    public function handle(ImportGithubRepositoryCommand $command): Generator
    {
        $owner = $this->ownerWithConnectedAccount($command);
        $exportId = $this->refusedExportId();

        if ($exportId->isEmpty()) {
            $request = new RequestManagedProjectExportCommand($this->folderName($command));

            $created = yield from Child::result($request);

            $exportId = Some::create($created->key);
        }

        $import = GithubImport::create($owner, $command->repositoryId, $command->fullName, $exportId->get());
        $importId = $import->id;

        yield AfterCommit::job(new CloneGithubRepository($importId));

        return $import;
    }

    private function ownerWithConnectedAccount(ImportGithubRepositoryCommand $command): ActorReference
    {
        $owner = $command->actor();
        $this->repositories->connectedAccountOf($owner);

        return $owner;
    }

    /**
     * The folder of the last import of this repository when GitHub refused it, so the clone tries that folder again.
     *
     * @return Option<string>
     */
    private function refusedExportId(): Option
    {
        $refused = $this->import->resolve()->filter(static fn (GithubImport $import) => $import->wasRefusedByGithub());

        return $refused->map(static fn (GithubImport $import): string => $import->export_id);
    }

    /**
     * The name of the new managed folder the clone goes to.
     */
    private function folderName(ImportGithubRepositoryCommand $command): string
    {
        return 'clone-'.basename($command->fullName);
    }
}
