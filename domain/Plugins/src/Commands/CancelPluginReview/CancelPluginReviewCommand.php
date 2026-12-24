<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\CancelPluginReview;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginReview;

/**
 * An owner of the journal, or who asked for it, stops a review that goes on; whether it was stopped.
 *
 * @extends Command<bool>
 */
#[PageCommand]
#[Policy(PluginReview::class, Authorize::Delete)]
final readonly class CancelPluginReviewCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
        #[Child(PluginReview::class)]
        public string $reviewId,
    ) {}
}
