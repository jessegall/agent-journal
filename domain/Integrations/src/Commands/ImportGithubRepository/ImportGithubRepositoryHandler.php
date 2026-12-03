<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ImportGithubRepository;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Commands\AskManagedProjectExport\AskManagedProjectExportCommand;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Exceptions\IntegrationNotConnected;
use Domain\Integrations\Jobs\CloneGithubRepository;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Models\IntegrationAccount;
use Generator;
use Illuminate\Contracts\Bus\Dispatcher;

#[AtomicChildren('the clone is asked for only with the managed folder it is cloned into')]
final readonly class ImportGithubRepositoryHandler implements CommandHandler
{
    public function __construct(private Dispatcher $jobs) {}

    /**
     * @return Generator<int, AskManagedProjectExportCommand, string, string>
     *
     * @throws IntegrationNotConnected when no GitHub account is connected
     */
    public function handle(ImportGithubRepositoryCommand $command): Generator
    {
        $owner = $command->dispatchedBy();
        IntegrationAccount::assertConnected(IntegrationAccount::githubOf($owner), IntegrationProvider::Github);
        $name = 'clone-'.basename($command->fullName);
        $exportId = yield new AskManagedProjectExportCommand($name);
        $import = GithubImport::request($owner, $command->repositoryId, $command->fullName, $exportId);
        $this->jobs->dispatch(new CloneGithubRepository($import->id));

        return $import->id;
    }
}
