<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Plugins\Data\ProjectPluginReviewFormData;
use Domain\Plugins\Data\ReviewAccountData;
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

        $accounts = ReviewAccountData::collect($this->accounts->accountsFor($viewer->actorId())->all());

        if ($accounts === []) {
            return new None();
        }

        return new Some(ProjectPluginReviewFormData::ofChoice($choice, array_values($accounts)));
    }
}
