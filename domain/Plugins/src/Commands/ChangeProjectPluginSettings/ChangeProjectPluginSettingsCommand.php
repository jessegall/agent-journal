<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\ChangeProjectPluginSettings;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Plugins\Data\UpdateProjectPluginSettingsData;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Resources\ProjectPluginResource;

/**
 * An owner of the journal, or an allowed owner of the project, sets the project's settings of its plugin: the values
 * its release declares, the files its checks are narrowed to and when they run.
 *
 * @extends Command<ProjectPluginResource>
 */
final readonly class ChangeProjectPluginSettingsCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
        #[Child(ProjectPlugin::class)]
        public string $projectPluginId,
        public UpdateProjectPluginSettingsData $data,
    ) {}
}
