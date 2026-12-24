<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Journal;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Contracts\ReviewChatStarter;
use Domain\Plugins\Data\ReviewConsentData;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginReview;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Illuminate\Support\Str;

/**
 * Starts the review of a check, as an owner of the journal approved for its project, and says when that is possible.
 */
final readonly class ReviewStarter
{
    /**
     * The most characters of the name of a chat.
     */
    private const int LABEL_LENGTH = 120;

    public function __construct(
        private Journal $journal,
        private ReviewAccountReader $accounts,
        private ProjectsApi $projects,
    ) {}

    /**
     * What starts the chats of reviews; none while nothing in the journal does.
     *
     * @return Option<ReviewChatStarter>
     */
    public function chats(): Option
    {
        $starters = $this->journal->extensions()->implementing(ReviewChatStarter::class)->make();

        return Option::fromValue(array_first($starters));
    }

    /**
     * Whether the actor can start a review of the run now.
     */
    public function isReadyFor(PluginCheckRun $run, string $actorId): bool
    {
        return $run->isReviewable()
            && $this->consentFor($run, $actorId)->isDefined()
            && ! $this->isGoingOn($run);
    }

    /**
     * The new review of the run, asked for by the actor; refused for a run without a report, while another review of it
     * goes on, and unless an owner approved it.
     */
    public function start(PluginCheckRun $run, Actor $actor): PluginReview
    {
        if (! $run->isReviewable()) {
            throw PluginRefused::nothingToReview();
        }

        if ($this->isGoingOn($run)) {
            throw PluginRefused::reviewGoesOn();
        }

        $id = strtolower((string) Str::ulid());

        $consent = $this->consentFor($run, $actor->actorId())
            ->getOrCall(static fn (): never => throw PluginRefused::reviewNotApproved());

        $conversation = $this->chats()->get()->start($run, $consent, $this->labelOf($run), self::messageOf($run, $id));

        return PluginReview::createFor($run, $consent, $conversation, $id, $actor->actorId(), $this->modelOf($consent));
    }

    /**
     * What an owner approved for the run, with an account the actor may use; none while no chat can be started.
     *
     * @param  PluginCheckRun  $run
     * @param  string  $actorId
     * @return Option<ReviewConsentData>
     */
    private function consentFor(PluginCheckRun $run, string $actorId): Option
    {
        if ($this->chats()->isEmpty()) {
            return new None();
        }

        return $run->reviewConsent()->filter(
            fn (ReviewConsentData $consent): bool => $this->accounts->accountFor($consent->accountId, $actorId)->isDefined(),
        );
    }

    /**
     * Whether an agent reviews the run now.
     */
    private function isGoingOn(PluginCheckRun $run): bool
    {
        return $run->root->reviews()->newestOfRun($run->id)->goingOn()->exists();
    }

    /**
     * The name of the chat.
     */
    private function labelOf(PluginCheckRun $run): string
    {
        $project = $this->projects->findById($run->project_id)
            ->map(static fn (ProjectContract $project): string => $project->name)
            ->getOrElse(PluginManifest::nameIn($run->release->manifest));

        return Str::limit(__('plugins.review_chat.label', ['project' => $project]), self::LABEL_LENGTH, '');
    }

    /**
     * What the agent is given to do.
     */
    private static function messageOf(PluginCheckRun $run, string $reviewId): string
    {
        return __('plugins.prompts.review.message', [
            'plugin' => $run->plugin_id,
            'run' => $run->id,
            'review' => $reviewId,
        ]);
    }

    /**
     * What the approved model is called.
     */
    private function modelOf(ReviewConsentData $consent): string
    {
        return Account::query()->whereKey($consent->accountId)->option()
            ->flatMap(static fn (Account $account): Option => $account->provider->findModel($consent->model))
            ->map(static fn (DriverModel $model): string => $model->label())
            ->getOrElse($consent->model);
    }
}
