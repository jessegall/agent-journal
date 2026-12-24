<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use Domain\Plugins\Commands\CancelPluginReview\CancelPluginReviewCommand;
use Domain\Plugins\Enums\ReviewStatus;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\SeedsReviews;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\CommandTest;

#[CommandTest(CancelPluginReviewCommand::class)]
final class CancelPluginReviewTest extends PluginPageTestCase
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

    public function test_a_review_that_runs_is_cancelled_once_and_its_turn_stops(): void
    {
        $this->allowReviews();

        $review = $this->startedReview();
        $turn = $this->turnOf($review);
        $cancel = new CancelPluginReviewCommand($review->plugin_id, $review->id);

        $this->assertTrue($this->dispatch($cancel));
        $this->assertSame(ReviewStatus::Cancelled, $this->storedReview($review->id)->state);
        $this->assertTrue($turn->refresh()->is_stop_requested);

        $this->assertFalse($this->dispatch($cancel));
    }
}
