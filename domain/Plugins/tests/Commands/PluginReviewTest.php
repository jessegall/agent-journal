<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use App\Drivers\Codex\AppServerDriver;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\DomainSwitches\Commands\UpdateDomainSwitch\UpdateDomainSwitchCommand;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Publishing\Dto\AgentFile;
use App\Engine\Publishing\Dto\PublicationRequest;
use App\Engine\Records\LinkReader;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Plugins\Commands\CancelPluginReview\CancelPluginReviewCommand;
use Domain\Plugins\Commands\EndPluginReview\EndPluginReviewCommand;
use Domain\Plugins\Commands\GivePluginReview\GivePluginReviewCommand;
use Domain\Plugins\Commands\RevokePluginRelease\RevokePluginReleaseCommand;
use Domain\Plugins\Commands\StartPluginReview\StartPluginReviewCommand;
use Domain\Plugins\Commands\SwitchPluginOff\SwitchPluginOffCommand;
use Domain\Plugins\Commands\UpdateProjectPluginReview\UpdateProjectPluginReviewCommand;
use Domain\Plugins\Data\GivePluginReviewData;
use Domain\Plugins\Data\ProjectPluginReviewData;
use Domain\Plugins\Data\ReviewRemarkData;
use Domain\Plugins\Enums\CheckRuns;
use Domain\Plugins\Enums\RemarkWeight;
use Domain\Plugins\Enums\ReviewState;
use Domain\Plugins\Enums\ReviewTime;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Jobs\PluginReviewSweeper;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginReview;
use Domain\Plugins\Publishing\PluginSkillSource;
use Domain\Plugins\Support\ResultRecipients;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\SeedsReviews;
use Domain\Profiles\Models\Profile;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\CommandTest;

#[CommandTest(UpdateProjectPluginReviewCommand::class)]
#[CommandTest(StartPluginReviewCommand::class)]
#[CommandTest(GivePluginReviewCommand::class)]
#[CommandTest(CancelPluginReviewCommand::class)]
#[CommandTest(EndPluginReviewCommand::class)]
final class PluginReviewTest extends PluginPageTestCase
{
    use ResolvesMessages;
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

    public function test_a_check_is_reviewed_only_once_an_owner_approved_it_for_the_grant_as_it_is(): void
    {
        $this->assertRefused(PluginRefused::reviewNotApproved(), $this->startedReview(...));

        $this->allowReviews();
        $this->choiceWithSettings($this->owner, $this->storedChoice($this->choice)->asResource(), [], CheckRuns::Manual);

        $this->assertRefused(PluginRefused::reviewNotApproved(), $this->startedReview(...));
        $this->assertDatabaseCount('plugin_reviews', 0);
    }

    public function test_only_an_owner_approves_and_only_what_an_account_of_theirs_offers(): void
    {
        $revision = $this->storedChoice($this->choice)->grant_revision;
        $model = $this->account->everydayModel()->key();

        $approve = fn (string $account, string $chosen): mixed => $this->dispatch(new UpdateProjectPluginReviewCommand(
            $this->choice->pluginId,
            $this->choice->id,
            ProjectPluginReviewData::new(
                true,
                $account,
                $chosen,
                $this->account->defaultEffortKey(),
                ReviewTime::Usual,
                $revision,
            ),
        ));

        $this->assertRefused(PluginRefused::unknownReviewer(), fn () => $approve($this->account->id, 'another-model'));
        $this->assertRefused(PluginRefused::unknownReviewer(), fn () => $approve('another-account', $model));

        $this->signIn($this->newActor());

        $this->assertRefused(PluginRefused::notOwner(), fn () => $approve($this->account->id, $model));

        $this->signIn($this->owner);

        $approve($this->account->id, $model);

        $this->assertSame($revision, $this->storedChoice($this->choice)->grant_revision);
    }

    public function test_the_agent_starts_on_what_was_approved_in_a_chat_about_the_check_and_can_only_read(): void
    {
        $this->allowReviews(time: ReviewTime::Usual);

        $review = $this->startedReview();
        $profile = Profile::query()->forAgent($review->agent_actor_id)->sole();

        $this->assertSame(ReviewState::Running, $review->state);
        $this->assertSame(ReviewTime::Usual, $review->minutes);
        $this->assertSame($this->account->everydayModel()->label(), $review->model);

        $this->assertSame('plugins.reviewer', $profile->key->get());
        $this->assertSame($this->account->everydayModel()->key(), $profile->model);
        $this->assertSame([ToolType::Read, ToolType::Skill], $profile->access->tools);
        $this->assertFalse($profile->access->writesFiles());
        $this->assertTrue($profile->access->dispatchRefusal(false)->isDefined());
        $this->assertTrue($profile->access->refusalOfJournalTool('tasks_update')->isDefined());

        $this->assertStringContainsString($review->id, $this->messagesIn($review->inbox_id)[0]->body);

        $subject = RecordReference::to(PluginCheckRun::class, $this->run->id);

        $this->assertSame([$review->inbox_id], $this->app->make(LinkReader::class)->idsWithSubject($subject, Inbox::class));
    }

    public function test_one_review_of_a_check_goes_on_at_a_time_and_a_check_without_a_report_gets_none(): void
    {
        $this->allowReviews();

        $review = $this->startedReview();

        $this->assertRefused(PluginRefused::reviewGoesOn(), $this->startedReview(...));

        $this->dispatch(new CancelPluginReviewCommand($review->plugin_id, $review->id));

        $this->assertSame(ReviewState::Cancelled, $this->storedReview($review->id)->state);
        $this->assertNotSame($review->id, $this->startedReview()->id);

        $this->run = $this->checkRunOf($this->choice, ['state' => 'failed']);

        $this->assertRefused(PluginRefused::nothingToReview(), $this->startedReview(...));
    }

    public function test_a_result_is_kept_once_and_leaves_the_findings_and_the_coverage_as_they_are(): void
    {
        $this->allowReviews();

        $review = $this->startedReview();
        $before = $this->run->refresh()->getRawOriginal();

        $this->give($review);

        $given = $this->storedReview($review->id);

        $this->assertSame(ReviewState::Given, $given->state);
        $this->assertSame('One cause.', $given->summary->get());
        $this->assertSame('src/Order.php', $given->remarks->toCollection()->sole()->path);

        $this->assertRefused(PluginRefused::reviewGiven(), fn () => $this->give($review));

        $this->assertSame($before, $this->run->refresh()->getRawOriginal());
        $this->assertSame(4, $this->run->findings()->count());
    }

    public function test_a_review_past_its_minutes_ends_late_stops_its_turn_and_gives_nothing_any_more(): void
    {
        $this->allowReviews();

        $review = $this->startedReview();
        $turn = $this->turnOf($review);

        $this->travel(4)->minutes();
        $this->sweep();

        $this->assertSame(ReviewState::Running, $this->storedReview($review->id)->state);

        $this->travel(2)->minutes();

        $this->assertRefused(PluginRefused::reviewLate(), fn () => $this->give($review));

        $this->sweep();

        $this->assertSame(ReviewState::Late, $this->storedReview($review->id)->state);
        $this->assertTrue($turn->refresh()->is_stop_requested);
        $this->assertRefused(PluginRefused::reviewLate(), fn () => $this->give($review));
    }

    public function test_a_review_is_cancelled_when_the_plugin_goes_off_or_its_release_is_revoked(): void
    {
        $this->allowReviews();

        $review = $this->startedReview();
        $turn = $this->turnOf($review);
        $revision = $this->storedChoice($this->choice)->grant_revision;

        $this->dispatch(new SwitchPluginOffCommand($this->choice->pluginId, $this->choice->projectId, $revision));

        Queue::assertPushed(PluginReviewSweeper::class);

        $this->assertRefused(PluginRefused::reviewCancelled(), fn () => $this->give($review));
        $this->assertFalse($this->mayRead($review));

        $this->sweep();

        $this->assertSame(ReviewState::Cancelled, $this->storedReview($review->id)->state);
        $this->assertTrue($turn->refresh()->is_stop_requested);
    }

    public function test_a_revoked_release_and_an_approval_taken_back_end_the_review_too(): void
    {
        $this->allowReviews();

        $review = $this->startedReview();

        $this->allowReviews(false);
        $this->sweep();

        $this->assertSame(ReviewState::Cancelled, $this->storedReview($review->id)->state);

        $this->allowReviews();

        $next = $this->startedReview();

        $this->dispatch(new RevokePluginReleaseCommand($this->choice->pluginId, $this->run->release_id));
        $this->sweep();

        $this->assertSame(ReviewState::Cancelled, $this->storedReview($next->id)->state);
    }

    public function test_its_agent_reads_the_check_while_the_review_stands_and_nobody_else_does_more_than_before(): void
    {
        $this->allowReviews();

        $review = $this->startedReview();

        $this->assertTrue($this->mayRead($review));
        $this->assertFalse($this->app->make(ResultRecipients::class)->mayRead($this->newActor()->actorId(), $this->run));

        $this->give($review);
        $this->travel(1)->hours();

        $this->assertTrue($this->mayRead($review));

        $this->dispatch(new CancelPluginReviewCommand($review->plugin_id, $review->id));

        $this->assertSame(ReviewState::Given, $this->storedReview($review->id)->state);
    }

    public function test_its_agent_gets_the_skills_of_the_plugin_as_long_as_it_may_read_the_check(): void
    {
        $this->allowReviews();

        $review = $this->startedReview();
        $agent = $this->app->make(ActorResolver::class)->findActor($review->agent_actor_id)->get();

        $skills = fn (): array => array_map(
            static fn (AgentFile $file): string => $file->path->relative,
            iterator_to_array($this->app->make(PluginSkillSource::class)->filesFor(PublicationRequest::of($agent)), false),
        );

        $this->assertContains('skills/imported/SKILL.md', $skills());

        $this->dispatch(new CancelPluginReviewCommand($review->plugin_id, $review->id));

        $this->assertSame([], $skills());
    }

    public function test_nothing_is_reviewed_while_the_profiles_are_off(): void
    {
        $this->allowReviews();
        $this->dispatch(new UpdateDomainSwitchCommand('profiles', UpdateDomainSwitchData::new(false)));
        $this->restartDomains();

        $this->assertRefused(PluginRefused::reviewNotApproved(), $this->startedReview(...));
    }

    /**
     * Gives a result with one remark as the agent of the review.
     */
    private function give(PluginReview $review): void
    {
        $remark = new ReviewRemarkData('src/Order.php', 8, 'This loop asks the database each time.', RemarkWeight::High);

        $command = new GivePluginReviewCommand(
            $review->plugin_id,
            $review->id,
            GivePluginReviewData::new('One cause.', [$remark]),
        );

        $agent = $this->app->make(ActorResolver::class)->findActor($review->agent_actor_id)->get();

        $this->asActor($agent, fn () => $this->dispatch($command));
    }

    /**
     * The turn the agent of the review works on.
     */
    private function turnOf(PluginReview $review): DriverRun
    {
        $run = $this->dispatch(new CreateDriverRunCommand(
            $review->agent_actor_id,
            $review->inbox_id,
            DriverRun::hashOf('review-token'),
            AppServerDriver::class,
        ));

        return DriverRun::query()->findOrFail($run->id);
    }

    /**
     * Runs the round of every minute.
     */
    private function sweep(): void
    {
        $this->app->call([new PluginReviewSweeper(), 'handle']);
    }

    /**
     * Whether the agent of the review may read the check now.
     */
    private function mayRead(PluginReview $review): bool
    {
        return $this->app->make(ResultRecipients::class)->mayRead($review->agent_actor_id, $this->run);
    }

    /**
     * Checks that the call is refused for the reason.
     *
     * @param  PluginRefused  $refusal
     * @param  callable(): mixed  $call
     */
    private function assertRefused(PluginRefused $refusal, callable $call): void
    {
        $this->assertThrows($call, PluginRefused::class, $refusal->getMessage());
    }
}
