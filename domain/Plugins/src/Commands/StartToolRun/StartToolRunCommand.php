<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\StartToolRun;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Resources\PluginCheckRunResource;

/**
 * An agent starts the check of a plugin that is on in the project it works in, by the tool the plugin adds for it.
 *
 * @extends Command<PluginCheckRunResource>
 */
final readonly class StartToolRunCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
        #[Child(ProjectPlugin::class)]
        public string $projectPluginId,
        public RunReach $reach = RunReach::Project,
    ) {}
}
