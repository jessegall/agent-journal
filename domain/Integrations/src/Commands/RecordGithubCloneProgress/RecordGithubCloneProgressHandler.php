<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RecordGithubCloneProgress;

use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Models\GithubImport;

final readonly class RecordGithubCloneProgressHandler extends IntegrationCommandHandler
{
    public function handle(RecordGithubCloneProgressCommand $command): bool
    {
        $import = GithubImport::findLockedOfAnyone($command->importId);

        return $import !== null && $import->recordProgress($command->progress);
    }
}
