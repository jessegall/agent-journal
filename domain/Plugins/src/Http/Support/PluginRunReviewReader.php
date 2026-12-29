<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use Domain\Plugins\Commands\CancelPluginReview\CancelPluginReviewCommand;
use Domain\Plugins\Commands\StartPluginReview\StartPluginReviewCommand;
use Domain\Plugins\Contracts\ReviewChatStarter;
use Domain\Plugins\Data\PluginRunReviewData;
use Domain\Plugins\Data\StateLabelData;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginReview;
use Domain\Plugins\Policies\PluginReviewPolicy;
use Domain\Plugins\Support\ReviewStarter;

/**
 * Reads the last review of a check for its page, with what the viewer may do with it.
 */
final readonly class PluginRunReviewReader
{
    public function __construct(
        private CurrentActor $current,
        private ActorNameReader $names,
        private ReviewStarter $starter,
        private PluginReviewPolicy $policy,
    ) {}

    /**
     * The last review of the run; none while nobody started one.
     *
     * @param  PluginCheckRun  $run
     * @return Option<PluginRunReviewData>
     */
    public function read(PluginCheckRun $run): Option
    {
        return $run->root->reviews()->newestOfRun($run->id)->option()->map($this->shown(...));
    }

    /**
     * Where the viewer starts a review of the run; none while that is not possible.
     *
     * @param  PluginCheckRun  $run
     * @return Option<string>
     */
    public function startHrefOf(PluginCheckRun $run): Option
    {
        $address = ReaderActionAddress::of(StartPluginReviewCommand::class, $run->plugin_id, [
            'run' => $run->id,
            ...ReaderActionAddress::QUIET,
        ]);

        $viewerId = $this->current->actor()->actorId();
        $isReady = $this->starter->isReadyFor($run->asResource(), $viewerId, $run->reviewConsent());

        return Option::when($isReady, $address);
    }

    /**
     * The review as the page shows it.
     */
    private function shown(PluginReview $review): PluginRunReviewData
    {
        return PluginRunReviewData::builder()
            ->id($review->id)
            ->state($review->state)
            ->label(StateLabelData::fromReviewStatus($review->state))
            ->agent($this->names->nameOrGone($review->agent_actor_id))
            ->model($review->model)
            ->time($review->minutes->label())
            ->at($review->asResource()->createdAt->toImmutable())
            ->summary($review->summary)
            ->remarks($review->remarks->all())
            ->stopHref($this->stopHrefOf($review))
            ->chatHref($this->chatHrefOf($review))
            ->build();
    }

    /**
     * Where the viewer stops the review; none once it ended, and for a viewer who may not stop it.
     *
     * @param  PluginReview  $review
     * @return Option<string>
     */
    private function stopHrefOf(PluginReview $review): Option
    {
        if (! $review->isRunning() || ! $this->policy->delete($this->current->actor(), $review)) {
            return new None();
        }

        $address = ReaderActionAddress::of(CancelPluginReviewCommand::class, $review->plugin_id, [
            'review' => $review->id,
            ...ReaderActionAddress::QUIET,
        ]);

        return new Some($address);
    }

    /**
     * The chat of the review; none for a viewer who did not start it, and while the chats are off.
     *
     * @param  PluginReview  $review
     * @return Option<string>
     */
    private function chatHrefOf(PluginReview $review): Option
    {
        if ($review->actor_id !== $this->current->actor()->actorId()) {
            return new None();
        }

        return $this->starter->chats()
            ->map(static fn (ReviewChatStarter $chats): string => $chats->addressOf($review->inbox_id));
    }
}
