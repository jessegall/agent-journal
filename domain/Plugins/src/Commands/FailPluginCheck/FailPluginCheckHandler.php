<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\FailPluginCheck;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Models\PluginCheckRun;

/**
 * Keeps why a check that started has no outcome.
 */
#[Handles(FailPluginCheckCommand::class)]
final readonly class FailPluginCheckHandler extends CommandHandler
{
    /**
     * Ends the run as failed for the reason.
     */
    public function handle(FailPluginCheckCommand $command, PluginCheckRun $run): bool
    {
        return $run->failWith($command->claim, $command->reason);
    }
}
