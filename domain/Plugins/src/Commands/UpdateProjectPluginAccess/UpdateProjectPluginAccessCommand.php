<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\UpdateProjectPluginAccess;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Plugins\Data\ProjectPluginAccessData;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Resources\ProjectPluginResource;

/**
 * An owner of the journal lets the owner of a project apply reviewed updates of its plugin within the permissions the
 * project holds, or stops letting them.
 *
 * @extends Command<ProjectPluginResource>
 */
#[PageCommand]
#[Policy(ProjectPlugin::class, Authorize::Update)]
final readonly class UpdateProjectPluginAccessCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
        #[Child(ProjectPlugin::class)]
        public string $projectPluginId,
        public ProjectPluginAccessData $data,
    ) {}
}
