<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\EndPluginReview;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginReview;

/**
 * The journal ends a review whose time is over or that is no longer approved; whether it ended.
 *
 * @extends Command<bool>
 */
final readonly class EndPluginReviewCommand extends Command
{
    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
        #[Child(PluginReview::class)]
        public string $reviewId,
    ) {}
}
