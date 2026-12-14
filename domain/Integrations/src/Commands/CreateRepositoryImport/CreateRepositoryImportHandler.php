<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateRepositoryImport;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\Integrations\Data\CreateRepositoryImportData;
use Domain\Integrations\Jobs\CloneRepository;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Support\GithubClient;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\CreateStorageOperationData;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\ProjectsApi;
use Generator;

#[Handles(CreateRepositoryImportCommand::class)]
final readonly class CreateRepositoryImportHandler extends CommandHandler
{
    public function __construct(
        private GithubClient $github,
        private SecretStorage $secrets,
        private ProjectsApi $projects,
    ) {}

    /**
     * Makes, in one transaction, the project with its volume and the import of the commit the preview showed, or of the tip
     * of the default branch when none was given, and yields the job that clones it; the same commit confirmed again gives
     * the import it made before.
     *
     * @param  CreateRepositoryImportCommand  $command
     * @param  IntegrationAccount  $account
     * @param  Actor  $actor
     * @param  CreateRepositoryImportData  $data
     * @return Generator<int, mixed, mixed, RepositoryImport>
     */
    public function handle(
        CreateRepositoryImportCommand $command,
        IntegrationAccount $account,
        Actor $actor,
        CreateRepositoryImportData $data,
    ): Generator {
        $values = $this->confirmedValuesOf($account, $data);

        $confirmed = RepositoryImport::query()
            ->confirmedAs($command->accountId, $values->repository, $values->commit)
            ->option();

        foreach ($confirmed as $import) {
            return $import;
        }

        $fill = yield $this->atomic($this->stepsOf($values));

        $import = RepositoryImport::create($account, $actor, $fill, $values);

        yield new CloneRepository($import->id);

        return $import;
    }

    /**
     * The repository with the branch and commit the import clones: the commit given, or the tip of the default branch now.
     */
    private function confirmedValuesOf(
        IntegrationAccount $account,
        CreateRepositoryImportData $data,
    ): CreateRepositoryImportData {
        $token = $this->secrets->open($account->secretReference(), $account->secretOwner());
        $preview = $this->github->previewOf($token, $data->repository);
        $commit = $data->commit === '' ? $preview->commit : $data->commit;

        return CreateRepositoryImportData::from([
            'repository' => $data->repository,
            'branch' => $preview->branch,
            'commit' => $commit,
        ]);
    }

    /**
     * Creates the project named after the repository, the volume its files are cloned into, and the work of filling it.
     *
     * @param  CreateRepositoryImportData  $data
     * @return Generator<int, BusMessage, mixed, void>
     */
    private function stepsOf(CreateRepositoryImportData $data): Generator
    {
        $projectData = CreateProjectData::from(['name' => basename($data->repository), 'folder' => '']);

        $project = yield $this->projects->createProjectCommand($projectData);

        yield $this->projects->createProjectStorageCommand($project->id);

        yield $this->projects->createStorageOperationCommand(
            $project->id,
            CreateStorageOperationData::from(['type' => StorageOperationType::Fill]),
        );
    }
}
