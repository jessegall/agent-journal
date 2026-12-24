<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\SwitchPluginOn;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Resources\ProjectPluginResource;

/**
 * An owner switches a plugin on for one project, with an approved release, in a checkout of that project or in
 * the folder on a machine it is linked to, on the grant revision they saw.
 *
 * @extends Command<ProjectPluginResource>
 */
#[PageCommand]
#[Policy(Plugin::class, Authorize::Update)]
final readonly class SwitchPluginOnCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $pluginId
     * @param  string  $releaseId
     * @param  string  $projectId
     * @param  int  $seenRevision
     * @param  Option<string>  $checkoutId  none for the linked folder
     */
    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
        #[Child(PluginRelease::class)]
        public string $releaseId,
        public string $projectId,
        public int $seenRevision,
        public Option $checkoutId = new None(),
    ) {}
}
