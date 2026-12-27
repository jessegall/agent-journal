<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\EndPluginCheck;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Models\PluginCheckRun;

/**
 * Keeps the outcome of a check on its run.
 */
#[Handles(EndPluginCheckCommand::class)]
final readonly class EndPluginCheckHandler extends CommandHandler
{
    /**
     * Ends the run with the report, or as failed when the project changed what the plugin may do meanwhile.
     */
    public function handle(EndPluginCheckCommand $command, PluginCheckRun $run): bool
    {
        return $run->endWith($command->claim, $command->snapshot, $command->report)
            || $run->failWith($command->claim, PluginCheckRun::GRANT_CHANGED);
    }
}
