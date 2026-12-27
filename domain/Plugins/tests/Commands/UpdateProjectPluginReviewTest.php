<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use Domain\Plugins\Commands\UpdateProjectPluginReview\UpdateProjectPluginReviewCommand;
use Domain\Plugins\Data\ProjectPluginReviewData;
use Domain\Plugins\Enums\CheckRuns;
use Domain\Plugins\Enums\ReviewTime;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\SeedsReviews;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(UpdateProjectPluginReviewCommand::class)]
final class UpdateProjectPluginReviewTest extends PluginPageTestCase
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

    public function test_a_check_is_reviewed_only_once_an_owner_approved_it_for_the_grant_as_it_is(): void
    {
        $this->assertRefused(PluginRefused::reviewNotApproved(), $this->startedReview(...));

        $this->allowReviews();
        $this->choiceWithSettings($this->owner, $this->storedChoice($this->choice)->asResource(), [], CheckRuns::Manual);

        $this->assertRefused(PluginRefused::reviewNotApproved(), $this->startedReview(...));
        $this->assertDatabaseCount('plugin_reviews', 0);
    }

    public function test_only_an_owner_approves_and_only_what_one_of_their_accounts_offers(): void
    {
        $revision = $this->storedChoice($this->choice)->grant_revision;
        $model = $this->account->provider->models()->everyday()->key();

        $approve = fn (string $account, string $chosen): mixed => $this->dispatch(new UpdateProjectPluginReviewCommand(
            $this->choice->pluginId,
            $this->choice->id,
            ProjectPluginReviewData::new(
                true,
                $account,
                $chosen,
                $this->account->provider->models()->defaultEffort()->key(),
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
}
