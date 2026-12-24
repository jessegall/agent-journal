<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use Domain\Plugins\Commands\EndPluginReview\EndPluginReviewCommand;
use Domain\Plugins\Commands\RevokePluginRelease\RevokePluginReleaseCommand;
use Domain\Plugins\Commands\SwitchPluginOff\SwitchPluginOffCommand;
use Domain\Plugins\Enums\ReviewStatus;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Jobs\EndEachFinishedReview;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\SeedsReviews;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\CommandTest;

#[CommandTest(EndPluginReviewCommand::class)]
final class EndPluginReviewTest extends PluginPageTestCase
{
    use SeedsReviews;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();

        $this->useReviewableRun();
    }

    public function test_a_review_past_its_minutes_ends_late_stops_its_turn_and_gives_nothing_any_more(): void
    {
        $this->allowReviews();

        $review = $this->startedReview();
        $turn = $this->turnOf($review);

        $this->travel(4)->minutes();
        $this->sweepReviews();

        $this->assertSame(ReviewStatus::Running, $this->storedReview($review->id)->state);

        $this->travel(2)->minutes();

        $this->assertRefused(PluginRefused::reviewLate(), fn () => $this->giveResult($review));

        $this->sweepReviews();

        $this->assertSame(ReviewStatus::Late, $this->storedReview($review->id)->state);
        $this->assertTrue($turn->refresh()->is_stop_requested);
        $this->assertRefused(PluginRefused::reviewLate(), fn () => $this->giveResult($review));
    }

    public function test_a_review_is_cancelled_when_the_plugin_goes_off_or_its_release_is_revoked(): void
    {
        $this->allowReviews();

        $review = $this->startedReview();
        $turn = $this->turnOf($review);
        $revision = $this->storedChoice($this->choice)->grant_revision;

        $this->dispatch(new SwitchPluginOffCommand($this->choice->pluginId, $this->choice->projectId, $revision));

        Queue::assertPushed(EndEachFinishedReview::class);

        $this->assertRefused(PluginRefused::reviewCancelled(), fn () => $this->giveResult($review));
        $this->assertFalse($this->canReadRun($review));

        $this->sweepReviews();

        $this->assertSame(ReviewStatus::Cancelled, $this->storedReview($review->id)->state);
        $this->assertTrue($turn->refresh()->is_stop_requested);
    }

    public function test_a_revoked_release_and_an_approval_taken_back_end_the_review_too(): void
    {
        $this->allowReviews();

        $review = $this->startedReview();

        $this->allowReviews(false);
        $this->sweepReviews();

        $this->assertSame(ReviewStatus::Cancelled, $this->storedReview($review->id)->state);

        $this->allowReviews();

        $next = $this->startedReview();

        $this->dispatch(new RevokePluginReleaseCommand($this->choice->pluginId, $this->run->release_id));
        $this->sweepReviews();

        $this->assertSame(ReviewStatus::Cancelled, $this->storedReview($next->id)->state);
    }
}
