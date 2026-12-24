<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\StartPluginCheck;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Plugins\Enums\CheckReach;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Resources\PluginCheckRunResource;

/**
 * An owner starts a manual check of a plugin on the checkout of a project it is switched on for, over its changes or the
 * whole project.
 *
 * @extends Command<PluginCheckRunResource>
 */
final readonly class StartPluginCheckCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
        public string $projectId,
        public CheckReach $reach = CheckReach::Changes,
    ) {}
}
