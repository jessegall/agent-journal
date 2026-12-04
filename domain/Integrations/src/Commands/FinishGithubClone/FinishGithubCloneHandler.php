<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\FinishGithubClone;

use App\Bus\Attributes\AtomicChildren;
use App\Projects\Commands\ConnectProjectFolder\ConnectProjectFolderCommand;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Exceptions\GithubImportRefused;
use Domain\Integrations\Models\GithubImport;
use Generator;

#[AtomicChildren('the clone ends only with its folder connected as a project')]
final readonly class FinishGithubCloneHandler extends IntegrationCommandHandler
{
    /**
     * @return Generator<int, ConnectProjectFolderCommand, null, void>
     *
     * @throws GithubImportRefused when the clone has ended
     */
    public function handle(FinishGithubCloneCommand $command): Generator
    {
        $import = GithubImport::findLockedOfAnyone($command->importId)
            ?? throw GithubImportRefused::ended($command->importId);

        $import->finish();
        $label = basename($import->full_name);

        yield new ConnectProjectFolderCommand($import->export_id, $label);
    }
}
