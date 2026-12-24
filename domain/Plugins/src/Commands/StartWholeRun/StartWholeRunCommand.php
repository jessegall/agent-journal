<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\StartWholeRun;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Resources\PluginCheckRunResource;

/**
 * The clock starts a check of the whole project, on behalf of the owner of the plugin.
 *
 * @extends Command<PluginCheckRunResource>
 */
#[InternalCommand]
final readonly class StartWholeRunCommand extends Command
{
    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
        public string $projectId,
    ) {}
}
