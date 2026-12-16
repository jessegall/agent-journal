<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\SaveToolkitSelection;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Profiles\ProfilesApi;
use Domain\Toolkits\Catalog\SelectionReviewer;
use Domain\Toolkits\Data\SaveToolkitSelectionData;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Images\BuildTargetResolver;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitSelection;
use Generator;
use PhpOption\None;
use PhpOption\Some;

#[Handles(SaveToolkitSelectionCommand::class)]
final readonly class SaveToolkitSelectionHandler extends CommandHandler
{
    public function __construct(
        private ProfilesApi $profiles,
        private SelectionReviewer $reviewer,
        private BuildTargetResolver $targets,
    ) {}

    /**
     * Locks the profile and its selection, reviews the Save against the catalogue and records it on the selection; a
     * choice it applies gets its build on the profile's driver, or an observation of the driver's target first.
     *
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
        $review = $this->reviewer->review($resource, $data);
        $selection = $existing->getOrCall(static fn (): ToolkitSelection => ToolkitSelection::create($review));

        $selection->saveChoice($actor, $review);

        if ($review->mode->isApplying()) {
            $change = $this->targets->reconcile($selection, new Some($resource), None::create());

            $selection->reconcile($change);

            foreach ($change->request as $request) {
                $build = ToolkitBuild::create($request);

                yield new RunToolkitBuild($build->id, $build->version);
            }

            yield from $change->observation;
        }

        return $selection;
    }
}
