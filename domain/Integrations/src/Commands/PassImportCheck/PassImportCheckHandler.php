<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\PassImportCheck;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Enums\ImportCheck;
use Domain\Integrations\Jobs\WriteImportOutcome;
use Domain\Integrations\Models\ProjectGithubAccount;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Projects\Contracts\ProjectsApi;
use Generator;

#[Handles(PassImportCheckCommand::class)]
final readonly class PassImportCheckHandler extends CommandHandler
{
    public function __construct(private ProjectsApi $projects) {}

    /**
     * The import with its project, the one of an earlier import of the same branch and commit when there is one.
     *
     * @param  PassImportCheckCommand  $command
     * @param  RepositoryImport  $import
     * @return Generator<int, WriteImportOutcome, mixed, RepositoryImport>
     */
    public function handle(PassImportCheckCommand $command, RepositoryImport $import): Generator
    {
        if (! $import->check_status->is(ImportCheck::Checking)) {
            return $import;
        }

        $earlier = RepositoryImport::query()
            ->confirmedAs($import->account_id, $command->preview)
            ->newestNumberFirst()
            ->option();

        foreach ($earlier as $found) {
            $import->passAs($found);

            yield new WriteImportOutcome($import->id);

            return $import;
        }

        $fill = $this->projects->startImport($command->preview->remote(), $command->preview->branch);

        $import->pass($command->preview, $fill);

        ProjectGithubAccount::create($import->account, $fill->projectId, $command->preview->repository);

        yield new WriteImportOutcome($import->id);

        return $import;
    }
}
