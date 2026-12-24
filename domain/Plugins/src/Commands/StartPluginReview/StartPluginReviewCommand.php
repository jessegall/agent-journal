<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\StartPluginReview;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Resources\PluginReviewResource;

/**
 * Someone who may read a check that ended has an agent review it, as an owner of the journal approved for the project.
 *
 * @extends Command<PluginReviewResource>
 */
#[Atomic]
#[PageCommand]
#[Policy(PluginCheckRun::class, Authorize::Read)]
final readonly class StartPluginReviewCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
        #[Child(PluginCheckRun::class)]
        public string $runId,
    ) {}
}
