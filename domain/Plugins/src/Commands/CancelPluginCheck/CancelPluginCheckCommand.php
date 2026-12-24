<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\CancelPluginCheck;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;

/**
 * An owner cancels a check run that has not ended; whether it was cancelled.
 *
 * @extends Command<bool>
 */
#[PageCommand]
#[Policy(PluginCheckRun::class, Authorize::Update)]
final readonly class CancelPluginCheckCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
        #[Child(PluginCheckRun::class)]
        public string $runId,
    ) {}
}
