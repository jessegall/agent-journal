<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\FinishGithubClone;

use App\Bus\Attributes\AtomicChildren;
use App\Projects\Commands\ConnectProjectFolder\ConnectProjectFolderCommand;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Exceptions\GithubImportRefused;
use Domain\Integrations\Resolvers\GithubImportResolver;
use Generator;

#[AtomicChildren('the clone ends only with its folder connected as a project')]
final readonly class FinishGithubCloneHandler extends IntegrationCommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private GithubImportResolver $import,

    ) {}

    /**
     * @return Generator<int, ConnectProjectFolderCommand, null, void>
     *
     * @throws GithubImportRefused when the clone has ended
     */
    public function handle(FinishGithubCloneCommand $command): Generator
    {
        $refusal = GithubImportRefused::ended($command->importId);
        $import = $this->import->forAnyoneWithId($command->importId)->resolveOrThrow($refusal);

        $import->finish();
        $label = basename($import->full_name);

        yield new ConnectProjectFolderCommand($import->export_id, $label);
    }
}
