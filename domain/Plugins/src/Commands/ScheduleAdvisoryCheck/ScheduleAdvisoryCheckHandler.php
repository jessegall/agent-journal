<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\ScheduleAdvisoryCheck;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Jobs\RunPluginCheck;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Generator;

/**
 * Records the scheduled run and lets the same worker as a manual check run it once the record is committed.
 */
#[Handles(ScheduleAdvisoryCheckCommand::class)]
final readonly class ScheduleAdvisoryCheckHandler extends CommandHandler
{
    /**
     * @param  ScheduleAdvisoryCheckCommand  $command
     * @param  Plugin  $plugin
     * @param  Actor  $actor
     * @return Generator<int, RunPluginCheck, mixed, PluginCheckRun>
     */
    public function handle(ScheduleAdvisoryCheckCommand $command, Plugin $plugin, Actor $actor): Generator
    {
        $run = $plugin->scheduleCheck($command->data, $actor);

        yield new RunPluginCheck($command->pluginId, $run->id);

        return $run;
    }
}
