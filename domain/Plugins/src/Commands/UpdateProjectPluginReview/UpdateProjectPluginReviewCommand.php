<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\UpdateProjectPluginReview;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Plugins\Data\ProjectPluginReviewData;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Resources\ProjectPluginResource;

/**
 * An owner of the journal lets an agent review the checks of a project's plugin, on the account and for the time they
 * choose, or stops letting it.
 *
 * @extends Command<ProjectPluginResource>
 */
#[PageCommand]
#[Policy(ProjectPlugin::class, Authorize::Update)]
final readonly class UpdateProjectPluginReviewCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
        #[Child(ProjectPlugin::class)]
        public string $projectPluginId,
        public ProjectPluginReviewData $data,
    ) {}
}
