<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use Domain\Plugins\Commands\UpdateProjectPluginReview\UpdateProjectPluginReviewCommand;
use Domain\Plugins\Data\ProjectPluginReviewFormData;
use Domain\Plugins\Data\ReviewAccountData;
use Domain\Plugins\Data\ReviewChoiceData;
use Domain\Plugins\Data\ReviewConsentData;
use Domain\Plugins\Enums\ReviewTime;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\ReviewAccountReader;
use Domain\Plugins\Support\ReviewStarter;

/**
 * Reads what an owner approved for the reviews of a project's plugin, with the choices they have.
 */
final readonly class ProjectPluginReviewReader
{
    public function __construct(
        private CurrentActor $current,
        private JournalOwners $owners,
        private ReviewAccountReader $accounts,
        private ReviewStarter $starter,
    ) {}

    /**
     * The form of the choice; none for a viewer who does not own the journal, while the plugin is off, and while the
     * journal has no chats, no profiles or no account to review on.
     *
     * @param  ProjectPlugin  $choice
     * @return Option<ProjectPluginReviewFormData>
     */
    public function read(ProjectPlugin $choice): Option
    {
        $viewer = $this->current->actor();

        if (! $choice->isOn() || ! $this->owners->includes($viewer) || $this->starter->chats()->isEmpty()) {
            return new None();
        }

        $accounts = $this->accounts->accountsFor($viewer->actorId())
            ->map(ReviewAccountData::fromAccount(...))
            ->values()
            ->all();

        if ($accounts === []) {
            return new None();
        }

        return new Some($this->formOf($choice, $accounts));
    }

    /**
     * The form with what was approved last, or the first account as it starts when that one is gone.
     *
     * @param  ProjectPlugin  $choice
     * @param  non-empty-list<ReviewAccountData>  $accounts
     * @return ProjectPluginReviewFormData
     */
    private function formOf(ProjectPlugin $choice, array $accounts): ProjectPluginReviewFormData
    {
        $values = array_column($accounts, 'value');

        $kept = $choice->review_consent
            ->filter(static fn (ReviewConsentData $consent): bool => in_array($consent->accountId, $values, true));

        return ProjectPluginReviewFormData::from([
            'isAllowed' => $kept->isDefined() && $choice->reviewConsent()->isDefined(),
            'href' => ReaderActionAddress::of(UpdateProjectPluginReviewCommand::class, $choice->plugin_id, [
                'projectPlugin' => $choice->id,
                'seenRevision' => $choice->grant_revision,
                ...ReaderActionAddress::QUIET,
            ]),
            'account' => $kept->map(static fn (ReviewConsentData $consent): string => $consent->accountId)
                ->getOrElse($accounts[0]->value),
            'model' => $kept->map(static fn (ReviewConsentData $consent): string => $consent->model)
                ->getOrElse($accounts[0]->model),
            'effort' => $kept->map(static fn (ReviewConsentData $consent): string => $consent->effort)
                ->getOrElse($accounts[0]->effort),
            'time' => (string) $kept->map(static fn (ReviewConsentData $consent): ReviewTime => $consent->time)
                ->getOrElse(ReviewTime::Usual)->value,
            'accounts' => $accounts,
            'times' => array_map(ReviewChoiceData::fromTime(...), ReviewTime::cases()),
        ]);
    }
}
