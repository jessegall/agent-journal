<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateRepositoryImport;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\CreateRepositoryImportData;
use Domain\Integrations\Enums\ImportCheck;
use Domain\Integrations\Jobs\CheckRepositoryImport;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Support\ImportStatusReader;
use Domain\Integrations\Support\WorkAccess;
use Domain\Integrations\Support\WorkingRunReader;
use Domain\Projects\Enums\ImportStatus;
use Generator;

#[Handles(CreateRepositoryImportCommand::class)]
final readonly class CreateRepositoryImportHandler extends CommandHandler
{
    public function __construct(
        private WorkAccess $access,
        private WorkingRunReader $runs,
        private ImportStatusReader $statuses,
    ) {}

    /**
     * The import as it was asked for, checked by a worker after the commit. The same request again gives the import
     * made before, unless that one was refused or failed.
     *
     * @param  CreateRepositoryImportCommand  $command
     * @param  IntegrationAccount  $account
     * @param  Actor  $actor
     * @param  CreateRepositoryImportData  $data
     * @return Generator<int, CheckRepositoryImport, mixed, RepositoryImport>
     */
    public function handle(
        CreateRepositoryImportCommand $command,
        IntegrationAccount $account,
        Actor $actor,
        CreateRepositoryImportData $data,
    ): Generator {
        $this->access->permitToImport($actor, $account, $data->repository);

        $standing = RepositoryImport::query()
            ->requestedAs($command->accountId, $data)
            ->newestNumberFirst()
            ->option()
            ->filterNot($this->hasFailed(...));

        foreach ($standing as $import) {
            return $import;
        }

        $import = RepositoryImport::requested($account, $actor, $data);

        $import->keepWork($this->runs->subjects());

        yield new CheckRepositoryImport($import->id);

        return $import;
    }

    /**
     * Whether the import was refused, or its files did not come.
     */
    private function hasFailed(RepositoryImport $import): bool
    {
        return match ($import->check_status) {
            ImportCheck::Checking => false,
            ImportCheck::Refused => true,
            ImportCheck::Passed => $this->statuses
                ->statusOf($import->project_id->get(), $import->fill_operation_id->get())
                ->is(ImportStatus::Failed),
        };
    }
}
