<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use Domain\Plugins\Commands\EndPluginReview\EndPluginReviewCommand;
use Domain\Plugins\Commands\RevokePluginRelease\RevokePluginReleaseCommand;
use Domain\Plugins\Commands\SwitchPluginOff\SwitchPluginOffCommand;
use Domain\Plugins\Enums\ReviewStatus;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Jobs\EndEachFinishedReview;
use Domain\Plugins\Models\PluginReview;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\SeedsReviews;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;

#[TestSubject(EndPluginReviewCommand::class)]
final class EndPluginReviewTest extends PluginPageTestCase
{
    use SeedsReviews;
    use CountsDatabaseQueries;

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

    public function test_an_idle_sweep_does_not_read_the_runs_of_active_reviews(): void
    {
        $this->allowReviews();
        $this->startedReview();

        $queries = $this->queriesOn('plugin_check_runs', $this->sweepReviews(...));

        $this->assertCount(0, $queries);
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

        $this->endQueuedReviews();

        $this->assertSame(ReviewStatus::Cancelled, $this->storedReview($review->id)->state);
        $this->assertTrue($turn->refresh()->is_stop_requested);
    }

    public function test_a_revoked_release_and_an_approval_taken_back_end_the_review_too(): void
    {
        $this->allowReviews();

        $review = $this->startedReview();

        $this->allowReviews(false);
        $this->endQueuedReviews();

        $this->assertSame(ReviewStatus::Cancelled, $this->storedReview($review->id)->state);

        $this->allowReviews();

        $next = $this->startedReview();

        $this->dispatch(new RevokePluginReleaseCommand($this->choice->pluginId, $this->run->release_id));
        $this->endQueuedReviews();

        $this->assertSame(ReviewStatus::Cancelled, $this->storedReview($next->id)->state);
    }

    #[WritesRecords('more running reviews than a test has time to start one by one')]
    public function test_a_late_review_behind_five_hundred_active_reviews_is_ended(): void
    {
        $this->allowReviews();
        $review = $this->startedReview();
        $turn = $this->turnOf($review);
        $rows = [];

        foreach (range(1, 501) as $number) {
            $rows[] = [
                ...$review->getRawOriginal(),
                'id' => sprintf('%026d', $number),
                'created_at' => now()->addHour(),
            ];
        }

        PluginReview::queryUnder($review->root()->getQuery())->insert($rows);
        $this->travel(6)->minutes();
        $this->sweepReviews();

        $this->assertSame(ReviewStatus::Late, $this->storedReview($review->id)->state);
        $this->assertTrue($turn->refresh()->is_stop_requested);
    }

    #[WritesRecords('more reviews of another project than a test has time to start one by one')]
    public function test_switching_off_reaches_a_review_behind_unrelated_reviews(): void
    {
        $this->allowReviews();
        $review = $this->startedReview();
        $turn = $this->turnOf($review);
        $other = $this->projectWithCheckout();
        $otherRunId = strtolower((string) Str::ulid());
        $runs = PluginCheckRun::queryUnder($review->root()->getQuery());
        $runs->insert([...$this->run->getRawOriginal(), 'id' => $otherRunId, 'project_id' => $other->id]);
        $rows = [];

        foreach (range(1, 501) as $number) {
            $rows[] = [...$review->getRawOriginal(), 'id' => sprintf('%026d', $number), 'run_id' => $otherRunId];
        }

        PluginReview::queryUnder($review->root()->getQuery())->insert($rows);
        $revision = $this->storedChoice($this->choice)->grant_revision;
        $this->dispatch(new SwitchPluginOffCommand($this->choice->pluginId, $this->choice->projectId, $revision));
        $this->endQueuedReviews();

        $this->assertSame(ReviewStatus::Cancelled, $this->storedReview($review->id)->state);
        $this->assertTrue($turn->refresh()->is_stop_requested);
        $this->assertSame(501, PluginReview::queryUnder($review->root()->getQuery())->running()->count());
    }

    /**
     * Runs the latest review-ending job dispatched by a consent change.
     */
    private function endQueuedReviews(): void
    {
        $job = Queue::pushed(EndEachFinishedReview::class)->last();

        $this->app->call([$job, 'handle']);
    }
}
