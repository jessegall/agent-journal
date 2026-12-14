<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\StartRepositoryReimport;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\Integrations\Data\CreateRepositoryImportData;
use Domain\Integrations\Jobs\CloneRepository;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Support\GithubClient;
use Domain\Projects\Data\CreateStorageOperationData;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\ProjectsApi;
use Generator;

#[Handles(StartRepositoryReimportCommand::class)]
final readonly class StartRepositoryReimportHandler extends CommandHandler
{
    public function __construct(
        private GithubClient $github,
        private SecretStorage $secrets,
        private ProjectsApi $projects,
    ) {}

    /**
     * Makes, in one transaction, a new volume of the failed import's project, the work of filling it and the import of the
     * repository's newest commit, and yields the job that clones it.
     *
     * @param  RepositoryImport  $import
     * @param  Actor  $actor
     * @return Generator<int, mixed, mixed, RepositoryImport>
     */
    public function handle(RepositoryImport $import, Actor $actor): Generator
    {
        $import->assertFailed();

        $account = $import->account;
        $token = $this->secrets->open($account->secretReference(), $account->secretOwner());
        $preview = $this->github->previewOf($token, $import->repository);

        $values = CreateRepositoryImportData::from([
            'repository' => $preview->repository,
            'branch' => $preview->branch,
            'commit' => $preview->commit,
        ]);

        $fill = yield $this->atomic($this->stepsOf($import->project_id->get()));

        $again = RepositoryImport::create($account, $actor, $fill, $values);

        yield new CloneRepository($again->id);

        return $again;
    }

    /**
     * Creates the project's new volume and the work of filling it.
     *
     * @param  string  $projectId
     * @return Generator<int, BusMessage, mixed, void>
     */
    private function stepsOf(string $projectId): Generator
    {
        yield $this->projects->createProjectStorageCommand($projectId);

        yield $this->projects->createStorageOperationCommand(
            $projectId,
            CreateStorageOperationData::from(['type' => StorageOperationType::Fill]),
        );
    }
}
