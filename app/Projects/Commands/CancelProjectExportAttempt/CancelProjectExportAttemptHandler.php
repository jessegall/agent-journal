<?php

declare(strict_types=1);

namespace App\Projects\Commands\CancelProjectExportAttempt;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Projects\ProjectExportAttemptResolver;

final readonly class CancelProjectExportAttemptHandler implements CommandHandler
{
    public function handle(CancelProjectExportAttemptCommand $command): void
    {
        $attempt = ProjectExportAttemptResolver::ofActor($command->attemptId)->locked()->optional()->resolve()->getOrElse(null);

        if ($attempt !== null) {
            $attempt->cancel();
        }
    }
}
