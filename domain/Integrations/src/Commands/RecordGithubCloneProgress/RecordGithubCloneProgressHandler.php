<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RecordGithubCloneProgress;

use App\Bus\Contracts\CommandHandler;
use Domain\Integrations\Models\GithubImport;

final readonly class RecordGithubCloneProgressHandler implements CommandHandler
{
    public function handle(RecordGithubCloneProgressCommand $command): bool
    {
        $import = GithubImport::findLockedOfAnyone($command->importId);

        return $import?->recordProgress($command->progress) ?? false;
    }
}
