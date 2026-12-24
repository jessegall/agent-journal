<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\ApplyPluginRelease;

use App\Engine\Bus\Attributes\Atomic;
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
 * Moves one project to a release that was compared, and approves that exact copy with it when nobody did yet: both, or
 * neither of the two.
 *
 * @extends Command<ProjectPluginResource>
 */
#[Atomic]
final readonly class ApplyPluginReleaseCommand extends Command implements AuthenticatedCommand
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
