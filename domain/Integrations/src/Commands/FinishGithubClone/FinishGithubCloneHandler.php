<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\FinishGithubClone;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Projects\Commands\ConnectProjectFolder\ConnectProjectFolderCommand;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Exceptions\GithubImportRefused;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Resolvers\GithubImportResolver;
use Generator;

/**
 * @deprecated
 */
#[Atomic]

final readonly class FinishGithubCloneHandler extends IntegrationCommandHandler
{
    /**
     * @param  GithubImportResolver<GithubImport>  $import
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private GithubImportResolver $import,

    ) {}

    /**
     * @return Generator<int, ConnectProjectFolderCommand, null, void>
     *
     * @throws GithubImportRefused when the clone has ended
     */
    public function handle(FinishGithubCloneCommand $command): Generator
    {
        $import = $this->import->acrossActors()->byId($command->importId)->resolve();

        $import->finish();

        $label = basename($import->full_name);

        yield new ConnectProjectFolderCommand($import->export_id, $label);
    }
}
