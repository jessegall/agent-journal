<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\StopDashboardButton;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;

/**
 * An owner stops the tool a button of a dashboard runs. A check is stopped as any other check.
 *
 * @extends Command<null>
 */
#[PageCommand]
#[Policy(Plugin::class, Authorize::Update)]
final readonly class StopDashboardButtonCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
        #[Child(ProjectPlugin::class)]
        public string $projectPluginId,
    ) {}
}
