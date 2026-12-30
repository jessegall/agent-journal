<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Journal;
use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Drivers\Accounts\Providers\ProviderModels;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Contracts\ReviewChatStarter;
use Domain\Plugins\Data\ReviewConsentData;
use Domain\Plugins\Data\StartedReviewData;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginReview;
use Domain\Plugins\Resources\PluginCheckRunResource;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Str;

/**
 * Starts the agent that reviews a check, as an owner of the journal approved for its project, and says when that is
 * possible.
 */
#[Scoped]
final readonly class ReviewStarter
{
    /**
     * The most characters of the name of a chat.
     */
    private const int LABEL_LIMIT = 120;

    public function __construct(
        private Journal $journal,
        private ReviewAccountReader $accounts,
        private ProjectsApi $projects,
        private AccountsApi $accountRecords,
    ) {}

    /**
     * What starts the chats of reviews; none while nothing in the journal does.
     *
     * @return Option<ReviewChatStarter>
     */
    public function chats(): Option
    {
        return $this->journal->extensions()->implementing(ReviewChatStarter::class)->makeFirst();
    }

    /**
     * Whether the actor can start a review of the run now, with what an owner approved for it.
     *
     * @param  PluginCheckRunResource  $run
     * @param  string  $actorId
     * @param  Option<ReviewConsentData>  $consent
     * @return bool
     */
    public function isReadyFor(PluginCheckRunResource $run, string $actorId, Option $consent = new None()): bool
    {
        return $run->state->hasReport()
            && $this->usableConsent($actorId, $consent)->isDefined()
            && ! self::isReviewed($run->id);
    }

    /**
     * Gives a new agent the review of the run for the actor, with what an owner approved for it; refused for a run
     * without a report, while another review of it runs, and without the approval.
     *
     * @param  PluginCheckRunResource  $run
     * @param  Actor  $actor
     * @param  Option<ReviewConsentData>  $consent
     * @return StartedReviewData
     */
    public function start(PluginCheckRunResource $run, Actor $actor, Option $consent = new None()): StartedReviewData
    {
        if (! $run->state->hasReport()) {
            throw PluginRefused::nothingToReview();
        }

        if (self::isReviewed($run->id)) {
            throw PluginRefused::reviewGoesOn();
        }

        $approved = $this->usableConsent($actor->actorId(), $consent)
            ->getOrThrow(PluginRefused::reviewNotApproved());

        return $this->startChat($run, $actor->actorId(), $approved);
    }

    /**
     * Starts the chat of the review with its agent.
     */
    private function startChat(
        PluginCheckRunResource $run,
        string $actorId,
        ReviewConsentData $consent,
    ): StartedReviewData {
        $id = strtolower((string) Str::ulid());

        $chat = $this->chats()->get()
            ->start($run->id, $consent, $this->labelOf($run->projectId), self::promptFor($run, $id));

        return StartedReviewData::from([
            'id' => $id,
            'actorId' => $actorId,
            'agentActorId' => $chat->agentActorId,
            'inboxId' => $chat->inboxId,
            'model' => $this->modelOf($consent),
            'minutes' => $consent->time,
        ]);
    }

    /**
     * What an owner approved, on an account the actor may use; none while no chat can be started.
     *
     * @param  string  $actorId
     * @param  Option<ReviewConsentData>  $consent
     * @return Option<ReviewConsentData>
     */
    private function usableConsent(string $actorId, Option $consent = new None()): Option
    {
        if ($this->chats()->isEmpty()) {
            return new None();
        }

        return $consent->filter($this->hasAccount(?, $actorId));
    }

    /**
     * Whether an agent reviews the run now.
     */
    private static function isReviewed(string $runId): bool
    {
        return PluginReview::queryUnder(Plugin::query())->newestOfRun($runId)->running()->exists();
    }

    /**
     * The name of the chat, after the project the check read.
     */
    private function labelOf(string $projectId): string
    {
        $project = $this->projects->findById($projectId)
            ->map(static fn (ProjectContract $project): string => $project->name)
            ->getOrElse(__('plugins.run.title'));

        return Str::substr(__('plugins.review_chat.label', ['project' => $project]), 0, self::LABEL_LIMIT);
    }

    /**
     * What the agent is given to do.
     */
    private static function promptFor(PluginCheckRunResource $run, string $reviewId): string
    {
        return __('plugins.prompts.review.message', [
            'plugin' => $run->pluginId,
            'run' => $run->id,
            'review' => $reviewId,
        ]);
    }

    /**
     * What the approved model is called.
     */
    private function modelOf(ReviewConsentData $consent): string
    {
        return $this->accountRecords->findById($consent->accountId)
            ->map(static fn (AccountContract $account): ProviderModels => $account->provider->models())
            ->flatMap(static fn (ProviderModels $models): Option => $models->find($consent->model))
            ->map(static fn (DriverModel $model): string => $model->label())
            ->getOrElse($consent->model);
    }

    /**
     * Whether the actor may use the account that was consented.
     */
    private function hasAccount(ReviewConsentData $given, string $actorId): bool
    {
        return $this->accounts->accountFor($given->accountId, $actorId)->isDefined();
    }
}
