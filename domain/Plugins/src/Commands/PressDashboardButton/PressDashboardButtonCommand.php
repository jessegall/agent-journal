<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\PressDashboardButton;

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
 * An owner presses a button on the dashboard of a plugin, which runs a tool of that plugin with the fields the dashboard
 * gives.
 *
 * @extends Command<null>
 */
#[PageCommand]
#[Policy(Plugin::class, Authorize::Update)]
final readonly class PressDashboardButtonCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $pluginId
     * @param  string  $projectPluginId
     * @param  string  $button  the key of the button, which only names one that stands on the dashboard
     */
    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
        #[Child(ProjectPlugin::class)]
        public string $projectPluginId,
        public string $button,
    ) {}
}
