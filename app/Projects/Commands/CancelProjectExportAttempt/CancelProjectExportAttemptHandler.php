<?php

declare(strict_types=1);

namespace App\Projects\Commands\CancelProjectExportAttempt;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Models\ProjectExportAttempt;

final readonly class CancelProjectExportAttemptHandler implements CommandHandler
{
    public function handle(CancelProjectExportAttemptCommand $command): void
    {
        $attempt = ProjectExportAttempt::findLockedOfActor($command->attemptId);

        if ($attempt !== null) {
            $attempt->cancel();
        }
    }
}
