<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\RevokePluginRelease;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;

/**
 * An owner revokes a release of a plugin: every project that uses it loses it at once.
 *
 * @extends Command<bool>
 */
#[PageCommand]
#[Policy(Plugin::class, Authorize::Update)]
final readonly class RevokePluginReleaseCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
        #[Child(PluginRelease::class)]
        public string $releaseId,
    ) {}
}
