<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CancelGithubClone;

use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Models\GithubImport;

final readonly class CancelGithubCloneHandler extends IntegrationCommandHandler
{
    public function handle(CancelGithubCloneCommand $command): void
    {
        $owner = $command->dispatchedBy();
        $import = GithubImport::findLockedOf($owner, $command->importId);
        $import->cancel();
    }
}
