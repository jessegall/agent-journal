<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\CancelPluginReview;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginReview;
use Domain\Plugins\Support\ReviewStopper;
use Generator;

/**
 * Cancels the review and stops the turn of its agent.
 */
#[Handles(CancelPluginReviewCommand::class)]
final readonly class CancelPluginReviewHandler extends CommandHandler
{
    public function __construct(private ReviewStopper $stopper) {}

    /**
     * Cancels the review.
     *
     * @param  CancelPluginReviewCommand  $command
     * @param  Plugin  $plugin
     * @param  PluginReview  $review
     * @return Generator<int, StopDriverRunCommand, mixed, bool>
     */
    public function handle(CancelPluginReviewCommand $command, Plugin $plugin, PluginReview $review): Generator
    {
        $isCancelled = $review->cancel();

        if ($isCancelled) {
            yield from $this->stopper->stopOf($review);
        }

        return $isCancelled;
    }
}
