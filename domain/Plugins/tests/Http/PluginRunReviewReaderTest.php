<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Http;

use App\Engine\DomainSwitches\Commands\UpdateDomainSwitch\UpdateDomainSwitchCommand;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use Domain\Plugins\Enums\ReviewTime;
use Domain\Plugins\Http\Support\PluginRunReviewReader;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\SeedsReviews;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(PluginRunReviewReader::class)]
final class PluginRunReviewReaderTest extends PluginPageTestCase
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

    public function test_an_owner_starts_and_stops_a_review_on_the_check(): void
    {
        $this->assertNull($this->get($this->runAddress())->inertiaProps('run.actions.reviewHref'));

        $this->allowReviews(time: ReviewTime::Long);

        $this->post($this->get($this->runAddress())->inertiaProps('run.actions.reviewHref'))->assertRedirect();

        $page = $this->get($this->runAddress());

        $page->assertInertia(fn (AssertableInertia $page) => $page
            ->where('review.state', 'running')
            ->where('review.time', '30 min')
            ->whereNot('review.chatHref', null)
            ->where('run.actions.reviewHref', null)
            ->where('findings.totals.findings', 4)
            ->etc());

        $this->post($page->inertiaProps('review.stopHref'))->assertRedirect();

        $this->get($this->runAddress())->assertInertia(fn (AssertableInertia $page) => $page
            ->where('review.state', 'cancelled')
            ->where('review.stopHref', null)
            ->whereNot('run.actions.reviewHref', null)
            ->etc());
    }

    public function test_another_owner_reads_a_review_without_its_chat_and_who_may_not_read_the_check_finds_nothing(): void
    {
        $this->allowReviews();
        $this->startedReview();
        $this->signIn($this->journalOwner()->fresh());

        $this->get($this->runAddress())->assertInertia(fn (AssertableInertia $page) => $page
            ->where('review.state', 'running')
            ->where('review.chatHref', null)
            ->whereNot('review.stopHref', null)
            ->etc());

        $this->assertHiddenFromOthers([$this->runAddress()]);
    }

    #[DataProvider('neededDomains')]
    public function test_nothing_of_the_reviews_shows_while_a_domain_they_need_is_off(string $domain): void
    {
        $this->allowReviews();
        $this->dispatch(new UpdateDomainSwitchCommand($domain, UpdateDomainSwitchData::new(false)));
        $this->restartDomains();

        $this->assertNull($this->get($this->runAddress())->inertiaProps('run.actions.reviewHref'));
    }

    /**
     * The domains a review is started with.
     *
     * @return array<string, array{string}>
     */
    public static function neededDomains(): array
    {
        return [
            'chats' => ['chat'],
            'profiles' => ['profiles'],
        ];
    }

    /**
     * The page of the check.
     */
    private function runAddress(): string
    {
        return route('plugins.checks.show', [$this->run->plugin_id, $this->run->id]);
    }
}
