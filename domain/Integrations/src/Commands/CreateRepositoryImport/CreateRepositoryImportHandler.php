<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateRepositoryImport;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use Domain\Integrations\Data\CreateRepositoryImportData;
use Domain\Integrations\Jobs\CloneRepository;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Support\GithubClient;
use Domain\Integrations\Support\IntegrationCredentials;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\ProjectsApi;
use Domain\Projects\Resources\StorageOperationResource;
use Generator;

#[Handles(CreateRepositoryImportCommand::class)]
final readonly class CreateRepositoryImportHandler extends CommandHandler
{
    public function __construct(
        private GithubClient $github,
        private IntegrationCredentials $credentials,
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

        $fill = $this->createFilledProject($values);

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
        $token = $this->credentials->open($account->githubReference(), $account->secretOwner());
        $preview = $this->github->previewOf($token, $data->repository);
        $commit = Option::fromText($data->commit)->isEmpty() ? $preview->commit : $data->commit;

        return CreateRepositoryImportData::from([
            'repository' => $data->repository,
            'branch' => $preview->branch,
            'commit' => $commit,
        ]);
    }

    /**
     * Creates the project named after the repository and reserves the volume its files are cloned into, and gives back the
     * work of filling it.
     */
    private function createFilledProject(CreateRepositoryImportData $data): StorageOperationResource
    {
        $project = $this->projects->create(CreateProjectData::clonedFrom("https://github.com/{$data->repository}.git"));

        return $this->projects->reserveImportDestination($project->id);
    }
}
