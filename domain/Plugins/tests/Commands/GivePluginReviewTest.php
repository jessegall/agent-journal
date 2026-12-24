<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use Domain\Plugins\Commands\CancelPluginReview\CancelPluginReviewCommand;
use Domain\Plugins\Commands\GivePluginReview\GivePluginReviewCommand;
use Domain\Plugins\Enums\ReviewStatus;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Support\ResultRecipients;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\SeedsReviews;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\CommandTest;

#[CommandTest(GivePluginReviewCommand::class)]
final class GivePluginReviewTest extends PluginPageTestCase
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

    public function test_a_result_is_kept_once_and_leaves_the_findings_and_the_coverage_as_they_are(): void
    {
        $this->allowReviews();

        $review = $this->startedReview();
        $before = $this->run->refresh()->getRawOriginal();

        $this->giveResult($review);

        $given = $this->storedReview($review->id);

        $this->assertSame(ReviewStatus::Given, $given->state);
        $this->assertSame('One cause.', $given->summary->get());
        $this->assertSame('src/Order.php', $given->remarks->toCollection()->sole()->path);

        $this->assertRefused(PluginRefused::reviewGiven(), fn () => $this->giveResult($review));

        $this->assertSame($before, $this->run->refresh()->getRawOriginal());
        $this->assertSame(4, $this->run->findings()->count());
    }

    public function test_its_agent_reads_the_check_while_the_review_stands_and_nobody_else_does_more_than_before(): void
    {
        $this->allowReviews();

        $review = $this->startedReview();

        $this->assertTrue($this->canReadRun($review));
        $this->assertFalse($this->app->make(ResultRecipients::class)->mayRead($this->newActor()->actorId(), $this->run));

        $this->giveResult($review);
        $this->travel(1)->hours();

        $this->assertTrue($this->canReadRun($review));

        $this->dispatch(new CancelPluginReviewCommand($review->plugin_id, $review->id));

        $this->assertSame(ReviewStatus::Given, $this->storedReview($review->id)->state);
    }
}
