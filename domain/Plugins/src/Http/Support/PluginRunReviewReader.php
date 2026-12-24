<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use Domain\Plugins\Commands\CancelPluginReview\CancelPluginReviewCommand;
use Domain\Plugins\Commands\StartPluginReview\StartPluginReviewCommand;
use Domain\Plugins\Data\PluginRunReviewData;
use Domain\Plugins\Data\StateLabelData;
use Domain\Plugins\Enums\ReviewState;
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
     * The last review of the run; none while nobody asked for one.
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

        return Option::when($this->starter->isReadyFor($run, $this->current->actor()->actorId()), $address);
    }

    /**
     * The review as the page shows it.
     */
    private function shown(PluginReview $review): PluginRunReviewData
    {
        $viewer = $this->current->actor();
        $isStoppable = $review->state->is(ReviewState::Running) && $this->policy->delete($viewer, $review);

        $stopHref = ReaderActionAddress::of(CancelPluginReviewCommand::class, $review->plugin_id, [
            'review' => $review->id,
            ...ReaderActionAddress::QUIET,
        ]);

        return PluginRunReviewData::from([
            'id' => $review->id,
            'state' => $review->state,
            'label' => StateLabelData::fromReviewState($review->state),
            'agent' => $this->names->nameOf($review->agent_actor_id),
            'model' => $review->model,
            'time' => $review->minutes->label(),
            'at' => $review->created_at?->toIso8601String(),
            'summary' => $review->summary,
            'remarks' => $review->remarks->all(),
            'stopHref' => Option::when($isStoppable, $stopHref),
            'chatHref' => Option::when(
                $review->actor_id === $viewer->actorId() && $this->starter->chats()->isDefined(),
                static fn (): string => route('chats.show', $review->inbox_id),
            ),
        ]);
    }
}
