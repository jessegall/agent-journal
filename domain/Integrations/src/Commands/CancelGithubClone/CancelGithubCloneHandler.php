<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CancelGithubClone;

use App\Bus\Contracts\CommandHandler;
use Domain\Integrations\Models\GithubImport;

final readonly class CancelGithubCloneHandler implements CommandHandler
{
    public function handle(CancelGithubCloneCommand $command): void
    {
        $owner = $command->dispatchedBy();
        $import = GithubImport::findLockedOf($owner, $command->importId);
        $import->cancel();
    }
}
