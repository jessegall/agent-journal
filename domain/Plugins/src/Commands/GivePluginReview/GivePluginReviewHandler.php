<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\GivePluginReview;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginReview;

/**
 * Keeps the result with the review, beside the findings of the check.
 */
#[Handles(GivePluginReviewCommand::class)]
final readonly class GivePluginReviewHandler extends CommandHandler
{
    /**
     * Keeps what the agent wrote.
     */
    public function handle(GivePluginReviewCommand $command, Plugin $plugin, PluginReview $review): PluginReview
    {
        $review->give($command->data);

        return $review;
    }
}
