<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\StartCloneAttempt;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\StartCloneAttemptData;
use Domain\Integrations\Models\RepositoryImport;

#[Handles(StartCloneAttemptCommand::class)]
final readonly class StartCloneAttemptHandler extends CommandHandler
{
    /**
     * The import with its next attempt written down.
     */
    public function handle(RepositoryImport $import, StartCloneAttemptData $data): RepositoryImport
    {
        $import->startAttempt($data);

        return $import;
    }
}
