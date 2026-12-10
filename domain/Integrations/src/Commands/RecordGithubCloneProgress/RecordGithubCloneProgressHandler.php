<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RecordGithubCloneProgress;

use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Resolvers\GithubImportResolver;
use PhpOption\Option;

/**
 * @deprecated
 */
final readonly class RecordGithubCloneProgressHandler extends IntegrationCommandHandler
{
    /**
     * @param  GithubImportResolver<Option<GithubImport>>  $import
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock]
        private GithubImportResolver $import,

    ) {}

    public function handle(RecordGithubCloneProgressCommand $command): bool
    {
        $import = $this->import->acrossActors()->byId($command->importId)->resolve();

        return $import->isDefined() && $import->get()->recordProgress($command->progress);
    }
}
