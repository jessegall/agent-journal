<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\EndCloneAttempt;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Models\RepositoryImport;

#[Handles(EndCloneAttemptCommand::class)]
final readonly class EndCloneAttemptHandler extends CommandHandler
{
    /**
     * The import, whose attempt logs in no longer.
     */
    public function handle(RepositoryImport $import): RepositoryImport
    {
        $import->endAttempt();

        return $import;
    }
}
