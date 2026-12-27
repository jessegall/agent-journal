<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\FailQueuedPluginCheck;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Models\PluginCheckRun;

/**
 * Keeps why a check could not start.
 */
#[Handles(FailQueuedPluginCheckCommand::class)]
final readonly class FailQueuedPluginCheckHandler extends CommandHandler
{
    /**
     * Ends the queued run as failed for the reason.
     */
    public function handle(FailQueuedPluginCheckCommand $command, PluginCheckRun $run): bool
    {
        return $run->failQueued($command->reason);
    }
}
