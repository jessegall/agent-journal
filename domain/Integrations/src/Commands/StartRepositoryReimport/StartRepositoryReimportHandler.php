<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\StartRepositoryReimport;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\Integrations\Data\CreateRepositoryImportData;
use Domain\Integrations\Jobs\CloneRepository;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Support\GithubClient;
use Domain\Projects\Data\CreateStorageOperationData;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\ProjectsApi;
use Domain\Projects\Resources\StorageOperationResource;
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
        $account = $import->account;
        $token = $this->secrets->open($account->secretReference(), $account->secretOwner());
        $preview = $this->github->previewOf($token, $import->repository);

        $values = CreateRepositoryImportData::from([
            'repository' => $preview->repository,
            'branch' => $preview->branch,
            'commit' => $preview->commit,
        ]);

        $fill = $this->createFill($import->project_id->get());

        $again = RepositoryImport::createRetryOf($import, $actor, $fill, $values);

        yield new CloneRepository($again->id);

        return $again;
    }

    /**
     * Creates the project's new volume and the work of filling it, which it gives back.
     */
    private function createFill(string $projectId): StorageOperationResource
    {
        $fillData = CreateStorageOperationData::from(['type' => StorageOperationType::Fill]);

        $this->projects->createStorage($projectId);

        return $this->projects->createStorageOperation($projectId, $fillData);
    }
}
