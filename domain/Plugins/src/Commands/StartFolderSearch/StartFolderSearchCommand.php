<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\StartFolderSearch;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Resources\PluginCheckRunResource;

/**
 * The journal has the plugin look which folders of the project it has to check, on behalf of the owner of the plugin.
 *
 * @extends Command<PluginCheckRunResource>
 */
#[InternalCommand]
final readonly class StartFolderSearchCommand extends Command
{
    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
        public string $projectId,
    ) {}
}
