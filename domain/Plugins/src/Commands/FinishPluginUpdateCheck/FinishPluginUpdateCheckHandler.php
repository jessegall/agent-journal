<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\FinishPluginUpdateCheck;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Models\Plugin;

/**
 * Records the latest update result while holding the plugin's lock.
 */
#[Handles(FinishPluginUpdateCheckCommand::class)]
final readonly class FinishPluginUpdateCheckHandler extends CommandHandler
{
    /**
     * Records the result when the plugin still exists and the check has yet to end.
     *
     * @param  FinishPluginUpdateCheckCommand  $command
     * @param  Option<Plugin>  $plugin
     * @return void
     */
    public function handle(FinishPluginUpdateCheckCommand $command, Option $plugin = new None()): void
    {
        foreach ($plugin as $installed) {
            $installed->finishUpdateCheck($command->key, $command->status);
        }
    }
}
