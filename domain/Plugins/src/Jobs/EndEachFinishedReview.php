<?php

declare(strict_types=1);

namespace Domain\Plugins\Jobs;

use App\Engine\Bus\CommandBus;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Plugins\Commands\EndPluginReview\EndPluginReviewCommand;
use Domain\Plugins\Enums\ReviewTime;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginReview;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;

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
     * @param  Option<string>  $pluginId
     * @param  Option<string>  $projectId
     * @param  Option<string>  $releaseId
     */
    public function __construct(
        private readonly Option $pluginId = new None(),
        private readonly Option $projectId = new None(),
        private readonly Option $releaseId = new None(),
    ) {}

    /**
     * Ends each review that is over.
     */
    public function handle(CommandBus $commands): void
    {
        $after = new None();

        do {
            $query = PluginReview::queryUnder(Plugin::query())->running();

            foreach ($after as $last) {
                $query->where('id', '>', $last);
            }

            foreach ($this->pluginId as $pluginId) {
                $query->where('plugin_id', $pluginId);
            }

            foreach ($this->projectId as $projectId) {
                $query->whereHas('run', static fn (Builder $run): Builder => $run->where('project_id', $projectId));
            }

            foreach ($this->releaseId as $releaseId) {
                $query->whereHas('run', static fn (Builder $run): Builder => $run->where('release_id', $releaseId));
            }

            if ($this->pluginId->isEmpty()) {
                $query->where('created_at', '<=', now()->subMinutes(ReviewTime::Short->value));
                $query->whereRaw("created_at + minutes * interval '1 minute' <= ?", [now()]);
            }

            $reviews = $query->oldest('id')->limit(self::REVIEWS_LIMIT)->get();

            foreach ($reviews as $review) {
                $after = new Some($review->id);

                $commands->dispatch(new EndPluginReviewCommand($review->plugin_id, $review->id));
            }
        } while ($reviews->count() === self::REVIEWS_LIMIT);
    }
}
