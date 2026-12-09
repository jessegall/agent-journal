<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ImportGithubRepository;

use App\Actors\ActorReference;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Results\AfterCommit;
use App\Projects\Commands\RequestManagedProjectExport\RequestManagedProjectExportCommand;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\ActorScope;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Exceptions\IntegrationNotConnected;
use Domain\Integrations\Jobs\CloneGithubRepository;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resolvers\GithubImportResolver;
use Domain\Integrations\Resolvers\IntegrationAccountResolver;
use Generator;
use PhpOption\Option;
use PhpOption\Some;

// ----------[ Scopes ]----------

#[Scoped(GithubImport::class, new ActorScope('actor'))]

// ----------[ Attributes ]----------

#[Atomic]

final readonly class ImportGithubRepositoryHandler extends IntegrationCommandHandler
{
    use InteractsWithBus;

    /**
     * @param  GithubImportResolver<Option<GithubImport>>  $import
     * @param  IntegrationAccountResolver<Option<IntegrationAccount>>  $account
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock, Scoped(GithubImportResolver::OF_REPOSITORY, GithubImportResolver::NEWEST_FIRST)]
        private GithubImportResolver $import,

        #[Optional, Scoped(IntegrationAccountResolver::OWNED_BY), Scoped(IntegrationAccountResolver::OF)]
        private IntegrationAccountResolver $account,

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

            $created = yield from $this->childResult($request);

            $exportId = Some::create($created->key);
        }

        $import = GithubImport::create($owner, $command->repositoryId, $command->fullName, $exportId->get());
        $importId = $import->id;

        yield new CloneGithubRepository($importId);

        return $import;
    }

    private function ownerWithConnectedAccount(ImportGithubRepositoryCommand $command): ActorReference
    {
        $owner = $command->actor();

        if (! $this->account->exists()) {
            throw IntegrationNotConnected::of(IntegrationProvider::Github);
        }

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
