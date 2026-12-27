<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\DomainSwitches\Commands\UpdateDomainSwitch\UpdateDomainSwitchCommand;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Publishing\Dto\AgentFile;
use App\Engine\Publishing\Dto\PublicationRequest;
use App\Engine\Records\LinkReader;
use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Plugins\Commands\CancelPluginReview\CancelPluginReviewCommand;
use Domain\Plugins\Commands\StartPluginReview\StartPluginReviewCommand;
use Domain\Plugins\Enums\ReviewStatus;
use Domain\Plugins\Enums\ReviewTime;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Publishing\PluginSkillSource;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\SeedsReviews;
use Domain\Profiles\Models\Profile;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(StartPluginReviewCommand::class)]
final class StartPluginReviewTest extends PluginPageTestCase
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

    public function test_the_agent_starts_on_what_was_approved_in_a_chat_about_the_check_and_can_only_read(): void
    {
        $this->allowReviews(time: ReviewTime::Usual);

        $review = $this->startedReview();
        $profile = Profile::query()->forAgent($review->agent_actor_id)->sole();

        $this->assertSame(ReviewStatus::Running, $review->state);
        $this->assertSame(ReviewTime::Usual, $review->minutes);
        $this->assertSame($this->account->provider->models()->everyday()->label(), $review->model);

        $this->assertSame('plugins.reviewer', $profile->key->get());
        $this->assertSame($this->account->provider->models()->everyday()->key(), $profile->model);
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

        $this->assertSame(ReviewStatus::Cancelled, $this->storedReview($review->id)->state);
        $this->assertNotSame($review->id, $this->startedReview()->id);

        $this->run = $this->checkRunOf($this->choice, ['state' => 'failed']);

        $this->assertRefused(PluginRefused::nothingToReview(), $this->startedReview(...));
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
}
