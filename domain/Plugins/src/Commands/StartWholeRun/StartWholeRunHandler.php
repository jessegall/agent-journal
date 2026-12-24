<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\StartWholeRun;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Enums\CheckTrigger;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Jobs\RunPluginCheck;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Generator;

/**
 * Records the run and lets the same worker as a check by hand run it once the record is committed.
 */
#[Handles(StartWholeRunCommand::class)]
final readonly class StartWholeRunHandler extends CommandHandler
{
    /**
     * Queues the run under the grant the project has now.
     *
     * @param  StartWholeRunCommand  $command
     * @param  Plugin  $plugin
     * @return Generator<int, RunPluginCheck, mixed, PluginCheckRun>
     */
    public function handle(StartWholeRunCommand $command, Plugin $plugin): Generator
    {
        $choice = $plugin->projectPlugins()->switchedOn()->forProject($command->projectId)->firstOrFail();

        $run = PluginCheckRun::createFor($choice, $plugin->actor_id, RunReach::Project, CheckTrigger::Schedule);

        yield new RunPluginCheck($command->pluginId, $run->id);

        return $run;
    }
}
