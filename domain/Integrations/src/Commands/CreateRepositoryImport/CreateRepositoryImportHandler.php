<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateRepositoryImport;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\CreateRepositoryImportData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\ProjectGithubAccount;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Support\ImportStatusReader;
use Domain\Integrations\Support\RepositoryPreviewReader;
use Domain\Integrations\Support\WorkAccess;
use Domain\Integrations\Support\WorkingRunReader;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Enums\ImportStatus;

#[Handles(CreateRepositoryImportCommand::class)]
final readonly class CreateRepositoryImportHandler extends CommandHandler
{
    public function __construct(
        private RepositoryPreviewReader $previews,
        private ProjectsApi $projects,
        private WorkAccess $access,
        private WorkingRunReader $runs,
        private ImportStatusReader $statuses,
    ) {}

    /**
     * Makes, in one transaction, the project with its volume and its GitHub account, and the import of the branch and
     * commit the preview showed. The same branch and commit confirmed again gives the import it made before, unless that
     * one failed.
     *
     * @param  CreateRepositoryImportCommand  $command
     * @param  IntegrationAccount  $account
     * @param  Actor  $actor
     * @param  CreateRepositoryImportData  $data
     * @return RepositoryImport
     */
    public function handle(
        CreateRepositoryImportCommand $command,
        IntegrationAccount $account,
        Actor $actor,
        CreateRepositoryImportData $data,
    ): RepositoryImport {
        $preview = $this->previews
            ->previewOf($this->access->permitToImport($actor, $account, $data->repository), $data->repository, $data->branch)
            ->at($data->commit);

        $confirmed = RepositoryImport::query()
            ->confirmedAs($command->accountId, $preview)
            ->newestNumberFirst()
            ->option()
            ->filterNot($this->hasFailed(...));

        foreach ($confirmed as $import) {
            return $import;
        }

        $fill = $this->projects->startImport($preview->remote(), $preview->branch);
        $import = RepositoryImport::create($account, $actor, $fill, $preview);

        $import->keepWork($this->runs->subjects());

        ProjectGithubAccount::create($account, $fill->projectId, $preview->repository);

        return $import;
    }

    /**
     * Whether the files of the import did not come.
     */
    private function hasFailed(RepositoryImport $import): bool
    {
        $status = $this->statuses->statusOf($import->project_id->get(), $import->fill_operation_id->get());

        return $status->is(ImportStatus::Failed);
    }
}
