<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\MakeDashboard;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Jobs\RunDashboard;
use Domain\Plugins\Models\PluginDashboard;
use Domain\Plugins\Models\ProjectPlugin;
use Generator;

/**
 * Records that a new dashboard is wanted, and makes it once that is committed. Two requests at once make one.
 */
#[Handles(MakeDashboardCommand::class)]
final readonly class MakeDashboardHandler extends CommandHandler
{
    /**
     * Requests the dashboard of the choice, the first time as a new one.
     *
     * @param  MakeDashboardCommand  $command
     * @param  ProjectPlugin  $projectPlugin
     * @return Generator<int, RunDashboard, mixed, PluginDashboard>
     */
    public function handle(MakeDashboardCommand $command, ProjectPlugin $projectPlugin): Generator
    {
        $dashboard = $projectPlugin->dashboard ?? PluginDashboard::createFor($projectPlugin);

        $dashboard->request();

        yield new RunDashboard($dashboard->plugin_id, $dashboard->id);

        return $dashboard;
    }
}
