<?php

declare(strict_types=1);

namespace App\Problems\Commands\ReleaseProblemRepair;

use App\Bus\Contracts\CommandHandler;
use App\Models\Problems\Problem;

/**
 * Opens the problem again with the refusal's reason, unless another repair was queued since.
 */
final readonly class ReleaseProblemRepairHandler implements CommandHandler
{
    public function handle(ReleaseProblemRepairCommand $command): void
    {
        $problem = Problem::findLockedById($command->problemId);

        if ($problem->queuedIntent()?->key === $command->intentKey) {
            $problem->releaseQueueWithReason($command->reason);
        }
    }
}
