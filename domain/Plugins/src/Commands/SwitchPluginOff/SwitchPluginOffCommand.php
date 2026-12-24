<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\SwitchPluginOff;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Plugins\Models\Plugin;

/**
 * An owner switches a plugin off for one project, on the grant revision they saw.
 *
 * @extends Command<bool>
 */
#[PageCommand]
#[Policy(Plugin::class, Authorize::Update)]
final readonly class SwitchPluginOffCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
        public string $projectId,
        public int $seenRevision,
    ) {}
}
