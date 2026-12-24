<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\MakeDashboard;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Resources\PluginDashboardResource;

/**
 * Makes the dashboard of a plugin for one project anew, after a check or as its time has come.
 *
 * @extends Command<PluginDashboardResource>
 */
#[InternalCommand]
final readonly class MakeDashboardCommand extends Command
{
    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
        #[Child(ProjectPlugin::class)]
        public string $projectPluginId,
    ) {}
}
