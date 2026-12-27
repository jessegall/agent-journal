<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\SearchFoldersAgain;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Resources\PluginCheckRunResource;

/**
 * Has a plugin look anew for the folders of a project, over those that are set.
 *
 * @extends Command<PluginCheckRunResource>
 */
#[PageCommand(PageAccess::Owners)]
#[Policy(Plugin::class, Authorize::Create)]
final readonly class SearchFoldersAgainCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
        public string $projectId,
    ) {}
}
