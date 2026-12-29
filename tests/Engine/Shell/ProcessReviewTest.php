<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Dto\ProcessReview;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProcessReview::class)]
final class ProcessReviewTest extends EngineTestCase
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeTime();
    }

    #[TestWith([59, false])]
    #[TestWith([60, true])]
    public function test_the_first_review_is_due_after_a_full_round(int $minutes, bool $isDue): void
    {
        $review = $this->reviewOf(started: $this->minutesAgo($minutes));

        $this->assertSame($isDue, $review->isDue(60));
    }

    #[TestWith([119, false])]
    #[TestWith([120, true])]
    public function test_the_next_review_is_due_a_full_round_later(int $minutes, bool $isDue): void
    {
        $requested = $this->minutesAgo($minutes - 60);
        $review = $this->reviewOf(started: $this->minutesAgo($minutes), requested: $requested);

        $this->assertSame($isDue, $review->isDue(60));
    }

    public function test_a_process_whose_start_is_not_known_is_never_due(): void
    {
        $review = $this->reviewOf();

        $this->assertFalse($review->isDue(1));
        $this->assertFalse($review->hasRunFor(1));
    }

    public function test_the_running_time_counts_from_the_last_reply(): void
    {
        $review = $this->reviewOf(started: $this->minutesAgo(90), kept: $this->minutesAgo(10));

        $this->assertTrue($review->hasRunFor(10));
        $this->assertFalse($review->hasRunFor(11));
    }

    public function test_a_request_is_open_until_a_reply_is_recorded(): void
    {
        $requested = $this->minutesAgo(5);

        $open = $this->reviewOf(requested: $requested, kept: $this->minutesAgo(6));
        $answered = $this->reviewOf(requested: $requested, kept: $requested);

        $this->assertTrue($open->openRequest()->isDefined());
        $this->assertTrue($answered->openRequest()->isEmpty());
    }

    public function test_an_agent_that_does_not_reply_has_the_rest_of_its_minutes_left(): void
    {
        $review = $this->reviewOf(unanswered: $this->minutesAgo(20));

        $this->assertTrue($review->isUnanswered());
        $this->assertTrue($review->isUnansweredFor(20));
        $this->assertFalse($review->isUnansweredFor(21));
        $this->assertSame(40, $review->minutesLeftOf(60));
        $this->assertSame(1, $review->minutesLeftOf(10));
    }

    /**
     * @param  Option<string>  $started
     * @param  Option<string>  $requested
     * @param  Option<string>  $kept
     * @param  Option<string>  $unanswered
     */
    private function reviewOf(
        Option $started = new None(),
        Option $requested = new None(),
        Option $kept = new None(),
        Option $unanswered = new None(),
    ): ProcessReview {
        return new ProcessReview($started, $requested, $kept, $unanswered, new None());
    }

    /**
     * @return Some<string>
     */
    private function minutesAgo(int $minutes): Some
    {
        return new Some(now()->subMinutes($minutes)->toIso8601String());
    }
}
