<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plugins\Commands\StartPluginReview\StartPluginReviewCommand;
use Domain\Plugins\Commands\UpdateProjectPluginReview\UpdateProjectPluginReviewCommand;
use Domain\Plugins\Data\ProjectPluginReviewData;
use Domain\Plugins\Enums\ReviewTime;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginReview;
use Domain\Plugins\Resources\ProjectPluginResource;
use Tests\Support\Attributes\WritesRecords;

/**
 * A check with findings an owner lets an agent review, on an account of theirs.
 */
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
            $this->account->everydayModel()->key(),
            $this->account->defaultEffortKey(),
            $time,
            $this->storedChoice($this->choice)->grant_revision,
        );

        $this->dispatch(new UpdateProjectPluginReviewCommand($this->choice->pluginId, $this->choice->id, $data));
    }

    /**
     * The review of the check the signed-in user asked for.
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
}
