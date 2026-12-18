<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\SaveToolkitSelection;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Profiles\Data\SaveToolkitSelectionData;
use Domain\Profiles\Exceptions\ProfileRefused;
use Domain\Profiles\Jobs\RequestProfileToolkitBuild;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Models\ToolkitSelection;
use Domain\Profiles\Support\SelectionReviewer;
use Generator;

#[Handles(SaveToolkitSelectionCommand::class)]
final readonly class SaveToolkitSelectionHandler extends CommandHandler
{
    public function __construct(private SelectionReviewer $reviewer) {}

    /**
     * Locks the profile and its selection, resolves the names of the kits chosen, reviews the Save against the
     * catalogue and records it on the selection; a choice it applies has its build requested on the profile's driver.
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
        $unavailable = ProfileRefused::toolkitsUnavailable();

        $profile = Profile::query()
            ->offered()
            ->whereKey($command->profileId)
            ->lockForUpdate()
            ->option()
            ->getOrThrow($unavailable);

        $existing = ToolkitSelection::query()->forProfile($command->profileId)->lockForUpdate()->option();
        $review = $this->reviewer->review($profile->asResource(), $data);
        $selection = $existing->getOrCall(static fn (): ToolkitSelection => ToolkitSelection::create($review));

        $selection->saveChoice($actor, $review);

        if ($review->mode->isApplying()) {
            yield new RequestProfileToolkitBuild($review->manifest->pins(), $profile->program->key());
        }

        return $selection;
    }
}
