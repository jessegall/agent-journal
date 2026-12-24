<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\GivePluginReview;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Plugins\Data\GivePluginReviewData;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginReview;
use Domain\Plugins\Resources\PluginReviewResource;

/**
 * The agent of a review gives its result, once.
 *
 * @extends Command<PluginReviewResource>
 */
final readonly class GivePluginReviewCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
        #[Child(PluginReview::class)]
        public string $reviewId,
        public GivePluginReviewData $data,
    ) {}
}
