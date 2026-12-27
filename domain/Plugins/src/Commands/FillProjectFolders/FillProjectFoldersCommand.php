<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\FillProjectFolders;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Plugins\Enums\CheckTrigger;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Resources\ProjectPluginResource;

/**
 * The journal sets the folders the plugin found in the project by itself; what somebody set there before stays.
 *
 * @extends Command<ProjectPluginResource>
 */
#[InternalCommand]
final readonly class FillProjectFoldersCommand extends Command
{
    /**
     * @param  string  $pluginId
     * @param  string  $projectPluginId
     * @param  list<string>  $checked
     * @param  list<string>  $leftOut
     * @param  CheckTrigger  $trigger  what started the search
     */
    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
        #[Child(ProjectPlugin::class)]
        public string $projectPluginId,
        public array $checked,
        public array $leftOut,
        public CheckTrigger $trigger,
    ) {}
}
