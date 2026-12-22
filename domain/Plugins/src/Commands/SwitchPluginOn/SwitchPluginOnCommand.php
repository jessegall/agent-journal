<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\SwitchPluginOn;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Resources\ProjectPluginResource;

/**
 * An owner switches a plugin on for one project, with an approved release, in a checkout of that project, on the grant
 * revision they saw.
 *
 * @extends Command<ProjectPluginResource>
 */
final readonly class SwitchPluginOnCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
        #[Child(PluginRelease::class)]
        public string $releaseId,
        public string $projectId,
        public string $checkoutId,
        public int $seenRevision,
    ) {}
}
