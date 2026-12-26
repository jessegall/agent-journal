<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\DeletePlugin;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Plugins\Models\Plugin;

/**
 * Deletes a plugin and its installed data.
 *
 * @extends Command<null>
 */
#[Policy(Plugin::class, Authorize::Delete)]
#[PageCommand(PageAccess::Owners, PageOutcome::List)]
final readonly class DeletePluginCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
    ) {}
}
