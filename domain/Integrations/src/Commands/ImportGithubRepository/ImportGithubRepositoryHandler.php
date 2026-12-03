<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ImportGithubRepository;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Commands\AskManagedProjectExport\AskManagedProjectExportCommand;
use Domain\Integrations\Enums\GithubImportStatus;
use Domain\Integrations\Exceptions\IntegrationNotConnected;
use Domain\Integrations\Jobs\CloneGithubRepository;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Support\GithubRepositories;
use Generator;
use Illuminate\Contracts\Bus\Dispatcher;

#[AtomicChildren('the clone is asked for only with the managed folder it is cloned into')]
final readonly class ImportGithubRepositoryHandler implements CommandHandler
{
    public function __construct(private Dispatcher $jobs, private GithubRepositories $repositories) {}

    /**
     * @return Generator<int, AskManagedProjectExportCommand, string, string>
     *
     * @throws IntegrationNotConnected when no GitHub account is connected
     */
    public function handle(ImportGithubRepositoryCommand $command): Generator
    {
        $owner = $command->dispatchedBy();
        $this->repositories->connectedAccountOf($owner);
        $previous = GithubImport::latestForRepository($owner, $command->repositoryId);

        if ($previous !== null && ! $previous->status->hasEnded()) {
            return $previous->id;
        }

        if ($previous?->status === GithubImportStatus::Failed && $previous->failure === 'github_refused') {
            $exportId = $previous->export_id;
        } else {
            $name = 'clone-'.basename($command->fullName);
            $exportId = yield new AskManagedProjectExportCommand($name);
        }

        $import = GithubImport::create($owner, $command->repositoryId, $command->fullName, $exportId);
        $this->jobs->dispatch(new CloneGithubRepository($import->id));

        return $import->id;
    }
}
