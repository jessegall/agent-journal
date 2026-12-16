<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ReconcileToolkitSelection;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\ProfilesApi;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Toolkits\Commands\Concerns\ReconcilesSelections;
use Domain\Toolkits\Images\BuildTargetResolver;
use Domain\Toolkits\Models\ToolkitSelection;
use Generator;

#[Handles(ReconcileToolkitSelectionCommand::class)]
final readonly class ReconcileToolkitSelectionHandler extends CommandHandler
{
    use ReconcilesSelections;

    public function __construct(
        private ProfilesApi $profiles,
        private BuildTargetResolver $targets,
    ) {}

    /**
     * Locks the profile and its selection in use, and applies what reconciling them changes; an observation the target
     * still waits for is queued after the commit.
     *
     * @param  ReconcileToolkitSelectionCommand  $command
     * @return Generator<int, object, mixed, list<ToolkitSelection>>
     */
    public function handle(ReconcileToolkitSelectionCommand $command): Generator
    {
        $profile = $this->profiles
            ->lockedOffered($command->profileId)
            ->map(static fn (Profile $found): ProfileResource => $found->asResource());

        $inUse = ToolkitSelection::query()->forProfile($command->profileId)->active()->lockForUpdate()->option();
        $reconciled = [];

        foreach ($inUse as $selection) {
            yield from $this->reconcileSelection($selection, $profile, $command->observation);

            $reconciled[] = $selection;
        }

        return $reconciled;
    }
}
