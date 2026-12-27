<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Drivers\Codex\AppServerDriver;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plugins\Commands\GivePluginReview\GivePluginReviewCommand;
use Domain\Plugins\Commands\StartPluginReview\StartPluginReviewCommand;
use Domain\Plugins\Commands\UpdateProjectPluginReview\UpdateProjectPluginReviewCommand;
use Domain\Plugins\Data\GivePluginReviewData;
use Domain\Plugins\Data\ProjectPluginReviewData;
use Domain\Plugins\Data\ReviewRemarkData;
use Domain\Plugins\Enums\RemarkWeight;
use Domain\Plugins\Enums\ReviewTime;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Jobs\EndEachFinishedReview;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginReview;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Plugins\Support\ResultRecipients;
use Domain\Profiles\ProfilesDomain;
use Tests\Support\Attributes\WritesRecords;

/**
 * A check with findings an owner lets an agent review, on an account of that owner.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
trait SeedsReviews
{
    use SeedsAccounts;
    use SeedsFindings;

    private ProjectPluginResource $choice;

    private PluginCheckRun $run;

    private Account $account;

    /**
     * Has a check that read two files, and an account to review it on.
     */
    #[WritesRecords('the files a check read, which only a container with a checker reports')]
    protected function useReviewableRun(): void
    {
        $this->choice = $this->choiceWithRules();
        $this->run = $this->runWithFindings($this->choice);
        $this->account = Account::query()->findOrFail($this->codexAccount('Work'));

        $files = [
            'checked' => ['inline-note'],
            'files' => ['src/Basket.php', 'src/Order.php'],
            'isComplete' => true,
        ];

        $this->run->forceFill(['coverage' => $files])->saveQuietly();
    }

    /**
     * The owner lets an agent review the checks of the project, or stops letting it.
     */
    protected function allowReviews(bool $isAllowed = true, ReviewTime $time = ReviewTime::Short): void
    {
        $data = ProjectPluginReviewData::new(
            $isAllowed,
            $this->account->id,
            $this->account->provider->models()->everyday()->key(),
            $this->account->provider->models()->defaultEffort()->key(),
            $time,
            $this->storedChoice($this->choice)->grant_revision,
        );

        $this->dispatch(new UpdateProjectPluginReviewCommand($this->choice->pluginId, $this->choice->id, $data));
    }

    /**
     * The review of the check the signed-in user started.
     */
    protected function startedReview(): PluginReview
    {
        $review = $this->dispatch(new StartPluginReviewCommand($this->run->plugin_id, $this->run->id));

        return $this->storedReview($review->id);
    }

    /**
     * The review as it is stored now.
     */
    protected function storedReview(string $id): PluginReview
    {
        return Plugin::query()->findOrFail($this->choice->pluginId)->reviews()->findOrFail($id);
    }

    /**
     * Gives a result with one remark as the agent of the review.
     */
    protected function giveResult(PluginReview $review): void
    {
        $remark = new ReviewRemarkData('src/Order.php', 8, 'This loop asks the database each time.', RemarkWeight::High);
        $data = GivePluginReviewData::new('One cause.', [$remark]);

        $agent = $this->app->make(ActorResolver::class)->findActor($review->agent_actor_id)->get();

        $this->asActor(
            $agent,
            fn () => $this->dispatch(new GivePluginReviewCommand($review->plugin_id, $review->id, $data)),
        );
    }

    /**
     * The turn the agent of the review works on.
     */
    protected function turnOf(PluginReview $review): DriverRun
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
     * Ends the reviews that are over, as the journal does each minute.
     */
    protected function sweepReviews(): void
    {
        $this->app->call([new EndEachFinishedReview(), 'handle']);
    }

    /**
     * Whether the agent of the review can read the check now.
     */
    protected function canReadRun(PluginReview $review): bool
    {
        return $this->app->make(ResultRecipients::class)->mayRead($review->agent_actor_id, $this->run);
    }

    /**
     * Asserts that the call is refused for the reason.
     *
     * @param  PluginRefused  $refusal
     * @param  callable(): mixed  $call
     */
    protected function assertRefused(PluginRefused $refusal, callable $call): void
    {
        $this->assertThrows($call, PluginRefused::class, $refusal->getMessage());
    }
}
