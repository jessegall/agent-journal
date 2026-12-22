<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\UpdateProjectPlugin;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Plugins\Data\UpdateProjectPluginData;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Resources\ProjectPluginResource;

/**
 * An owner of the journal, or an allowed owner of the project, moves one project to another approved release of its
 * plugin after reviewing the comparison; the other projects keep theirs.
 *
 * @extends Command<ProjectPluginResource>
 */
final readonly class UpdateProjectPluginCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
        #[Child(ProjectPlugin::class)]
        public string $projectPluginId,
        #[Child(PluginRelease::class)]
        public string $releaseId,
        public UpdateProjectPluginData $data,
    ) {}
}
