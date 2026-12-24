<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\EndPluginReview;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginReview;
use Domain\Plugins\Support\ReviewStopper;
use Generator;

/**
 * Marks the review late or cancelled and stops the turn of its agent.
 */
#[Handles(EndPluginReviewCommand::class)]
final readonly class EndPluginReviewHandler extends CommandHandler
{
    public function __construct(private ReviewStopper $stopper) {}

    /**
     * Ends the review when it is over.
     *
     * @param  EndPluginReviewCommand  $command
     * @param  Plugin  $plugin
     * @param  PluginReview  $review
     * @return Generator<int, StopDriverRunCommand, mixed, bool>
     */
    public function handle(EndPluginReviewCommand $command, Plugin $plugin, PluginReview $review): Generator
    {
        if (! $review->isOver()) {
            return false;
        }

        $review->endOver();

        yield from $this->stopper->stopOf($review->inbox_id);

        return true;
    }
}
