<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\SaveToolkitSelection;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Profiles\ProfilesApi;
use Domain\Toolkits\Data\SaveToolkitSelectionData;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitSelection;
use Domain\Toolkits\SelectionReviewer;

#[Handles(SaveToolkitSelectionCommand::class)]
final readonly class SaveToolkitSelectionHandler extends CommandHandler
{
    public function __construct(
        private ProfilesApi $profiles,
        private SelectionReviewer $reviewer,
    ) {}

    /**
     * Locks the profile and its selection, reviews the Save against the catalogue and records it on the selection.
     */
    public function handle(
        SaveToolkitSelectionCommand $command,
        Actor $actor,
        SaveToolkitSelectionData $data,
    ): ToolkitSelection {
        $unavailable = ToolkitRefused::profileUnavailable();
        $profile = $this->profiles->lockedOffered($command->profileId)->getOrThrow($unavailable);
        $existing = ToolkitSelection::query()->forProfile($command->profileId)->lockForUpdate()->option();
        $review = $this->reviewer->review($profile->asResource(), $data);
        $selection = $existing->getOrCall(static fn (): ToolkitSelection => ToolkitSelection::create($review));

        $selection->saveChoice($actor, $review);

        return $selection;
    }
}
