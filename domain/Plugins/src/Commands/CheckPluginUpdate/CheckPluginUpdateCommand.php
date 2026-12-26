<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\CheckPluginUpdate;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Plugins\Models\Plugin;

/**
 * Queues a check for releases at the plugin's original source.
 *
 * @extends Command<null>
 */
#[PageCommand(PageAccess::Owners)]
#[Policy(Plugin::class, Authorize::Create)]
final readonly class CheckPluginUpdateCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
    ) {}
}
