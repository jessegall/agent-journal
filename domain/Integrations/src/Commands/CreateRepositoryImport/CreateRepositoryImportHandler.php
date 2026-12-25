<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateRepositoryImport;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\CreateRepositoryImportData;
use Domain\Integrations\Jobs\CloneRepository;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\ProjectGithubAccount;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Support\RepositoryPreviewReader;
use Domain\Integrations\Support\WorkAccess;
use Domain\Integrations\Support\WorkingRunReader;
use Domain\Projects\Contracts\ProjectsApi;
use Generator;

#[Handles(CreateRepositoryImportCommand::class)]
final readonly class CreateRepositoryImportHandler extends CommandHandler
{
    public function __construct(
        private RepositoryPreviewReader $previews,
        private ProjectsApi $projects,
        private WorkAccess $access,
        private WorkingRunReader $runs,
    ) {}

    /**
     * Makes, in one transaction, the project with its volume and its GitHub account, and the import of the branch and
     * commit the preview showed, and yields the job that clones it; the same branch and commit confirmed again gives the import it made before.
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
        $preview = $this->previews
            ->previewOf($this->access->permitToImport($actor, $account, $data->repository), $data->repository, $data->branch)
            ->at($data->commit);

        $confirmed = RepositoryImport::query()
            ->confirmedAs($command->accountId, $preview)
            ->option();

        foreach ($confirmed as $import) {
            return $import;
        }

        $fill = $this->projects->startImport($preview->remote(), $preview->branch);
        $import = RepositoryImport::create($account, $actor, $fill, $preview);

        $import->keepWork($this->runs->subjects());

        ProjectGithubAccount::create($account, $fill->projectId, $preview->repository);

        yield new CloneRepository($import->id);

        return $import;
    }
}
