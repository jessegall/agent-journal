<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\SaveToolkitSelection;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Profiles\ProfilesApi;
use Domain\Toolkits\Catalog\SelectionReviewer;
use Domain\Toolkits\Catalog\ToolkitDrafter;
use Domain\Toolkits\Commands\Concerns\ReconcilesSelections;
use Domain\Toolkits\Data\SaveToolkitSelectionData;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Images\BuildTargetResolver;
use Domain\Toolkits\Models\ToolkitSelection;
use Generator;

#[Handles(SaveToolkitSelectionCommand::class)]
final readonly class SaveToolkitSelectionHandler extends CommandHandler
{
    use ReconcilesSelections;

    public function __construct(
        private ProfilesApi $profiles,
        private ToolkitDrafter $drafter,
        private SelectionReviewer $reviewer,
        private BuildTargetResolver $targets,
    ) {}

    /**
     * Locks the profile and its selection, resolves the names of the kits chosen, reviews the Save against the
     * catalogue and records it on the selection; a choice it applies gets its build on the profile's driver, or an
     * observation of the driver's target first.
     *
     * @param  SaveToolkitSelectionCommand  $command
     * @param  Actor  $actor
     * @param  SaveToolkitSelectionData  $data
     * @return Generator<int, object, mixed, ToolkitSelection>
     */
    public function handle(
        SaveToolkitSelectionCommand $command,
        Actor $actor,
        SaveToolkitSelectionData $data,
    ): Generator {
        $unavailable = ToolkitRefused::profileUnavailable();
        $profile = $this->profiles->lockedOffered($command->profileId)->getOrThrow($unavailable);
        $existing = ToolkitSelection::query()->forProfile($command->profileId)->lockForUpdate()->option();
        $resource = $profile->asResource();
        $chosen = $this->drafter->referencesOf($data->chosen);
        $review = $this->reviewer->review($resource, $data, $chosen);
        $selection = $existing->getOrCall(static fn (): ToolkitSelection => ToolkitSelection::create($review));

        $selection->saveChoice($actor, $review);

        if ($review->mode->isApplying()) {
            yield from $this->reconcileSelection($selection, new Some($resource), None::create());
        }

        return $selection;
    }
}
