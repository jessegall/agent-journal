<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\RestoreProjectPlugin;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Plugins\Data\RestoreProjectPluginData;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Resources\ProjectPluginResource;

/**
 * An owner of the journal moves one project back to the release, settings and permissions it used before its last
 * update; the other projects keep theirs.
 *
 * @extends Command<ProjectPluginResource>
 */
#[PageCommand(outcome: PageOutcome::Record)]
#[Policy(ProjectPlugin::class, Authorize::Update)]
final readonly class RestoreProjectPluginCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
        #[Child(ProjectPlugin::class)]
        public string $projectPluginId,
        public RestoreProjectPluginData $data,
    ) {}
}
