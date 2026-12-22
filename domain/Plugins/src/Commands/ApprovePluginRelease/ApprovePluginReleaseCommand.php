<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\ApprovePluginRelease;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Resources\PluginReleaseResource;

/**
 * An owner approves one exact release of a plugin: the copy whose digest they reviewed.
 *
 * @extends Command<PluginReleaseResource>
 */
final readonly class ApprovePluginReleaseCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
        #[Child(PluginRelease::class)]
        public string $releaseId,
        public string $reviewedDigest,
    ) {}
}
