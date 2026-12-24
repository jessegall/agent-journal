<?php

declare(strict_types=1);

namespace Domain\Plugins\Jobs;

use App\Engine\Bus\CommandBus;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Plugins\Commands\EndPluginReview\EndPluginReviewCommand;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginReview;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Ends the reviews whose time is over and those an owner no longer approves.
 */
#[RunEvery(1)]
final class EndEachFinishedReview implements BusMessage, ShouldQueue
{
    use Queueable;

    /**
     * The most reviews looked at in one round.
     */
    private const int REVIEWS_LIMIT = 500;

    /**
     * Ends each review that is over.
     */
    public function handle(CommandBus $commands): void
    {
        $reviews = PluginReview::queryUnder(Plugin::query())
            ->running()
            ->oldest('id')
            ->limit(self::REVIEWS_LIMIT)
            ->get();

        foreach ($reviews as $review) {
            $commands->dispatch(new EndPluginReviewCommand($review->plugin_id, $review->id));
        }
    }
}
