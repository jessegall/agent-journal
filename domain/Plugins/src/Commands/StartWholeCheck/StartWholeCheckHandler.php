<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\StartWholeCheck;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Jobs\RunPluginCheck;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Generator;

/**
 * Records the run and lets the same worker as a check by hand run it once the record is committed.
 */
#[Handles(StartWholeCheckCommand::class)]
final readonly class StartWholeCheckHandler extends CommandHandler
{
    /**
     * @param  StartWholeCheckCommand  $command
     * @param  Plugin  $plugin
     * @return Generator<int, RunPluginCheck, mixed, PluginCheckRun>
     */
    public function handle(StartWholeCheckCommand $command, Plugin $plugin): Generator
    {
        $choice = $plugin->projectPlugins()->switchedOn()->forProject($command->projectId)->firstOrFail();

        $run = PluginCheckRun::onScheduleFor($choice, $plugin->actor_id);

        yield new RunPluginCheck($plugin->id, $run->id);

        return $run;
    }
}
