<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ClaimTaskWaits;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tasks\Models\TaskWait;

#[Handles(ClaimTaskWaitsCommand::class)]
final readonly class ClaimTaskWaitsHandler extends CommandHandler
{
    /**
     * Claims each wait that still stands as it was read.
     *
     * @param  ClaimTaskWaitsCommand  $command
     * @return list<string>
     */
    public function handle(ClaimTaskWaitsCommand $command): array
    {
        $claimed = [];

        foreach ($command->seenAt as $waitId => $seenAt) {
            if (TaskWait::claim($waitId, $seenAt)) {
                $claimed[] = $waitId;
            }
        }

        return $claimed;
    }
}
