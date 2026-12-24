<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Http;

use App\Engine\DomainSwitches\Commands\UpdateDomainSwitch\UpdateDomainSwitchCommand;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use Domain\Plugins\Http\Support\PluginRunReviewReader;
use Domain\Plugins\Http\Support\ProjectPluginReviewReader;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\SeedsReviews;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\Tests;

#[Tests(PluginRunReviewReader::class)]
#[Tests(ProjectPluginReviewReader::class)]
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

    public function test_an_owner_approves_reviews_on_the_project_and_starts_and_stops_one_on_the_check(): void
    {
        $this->assertNull($this->get($this->runAddress())->inertiaProps('run.actions.reviewHref'));

        $review = $this->get($this->projectAddress())->inertiaProps('choice.review');

        $this->assertFalse($review['isAllowed']);
        $this->assertSame(['5', '15', '30'], array_column($review['times'], 'value'));
        $this->assertContains('Work', array_column($review['accounts'], 'label'));

        $this->post($review['href'], [
            'isAllowed' => true,
            'account' => $review['account'],
            'model' => $review['model'],
            'effort' => $review['effort'],
            'time' => '30',
        ])->assertRedirect();

        $this->get($this->projectAddress())->assertInertia(fn (AssertableInertia $page) => $page
            ->where('choice.review.isAllowed', true)
            ->where('choice.review.time', '30')
            ->etc());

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
        $this->assertNull($this->get($this->projectAddress())->inertiaProps('choice.review'));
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

    /**
     * The page of the plugin on the project.
     */
    private function projectAddress(): string
    {
        return route('plugins.projects.show', [$this->choice->pluginId, $this->choice->projectId]);
    }
}
