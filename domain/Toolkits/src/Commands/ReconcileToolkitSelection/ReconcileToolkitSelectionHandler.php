<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ReconcileToolkitSelection;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\ProfilesApi;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Toolkits\Images\BuildTargetResolver;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitSelection;
use Generator;

#[Handles(ReconcileToolkitSelectionCommand::class)]
final readonly class ReconcileToolkitSelectionHandler extends CommandHandler
{
    public function __construct(
        private ProfilesApi $profiles,
        private BuildTargetResolver $targets,
    ) {}

    /**
     * Locks the profile and its selection in use, and applies what reconciling them changes; an observation the target
     * still waits for is queued after the commit.
     *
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
            $change = $this->targets->reconcile($selection, $profile, $command->observation);

            $selection->reconcile($change);

            foreach ($change->request as $request) {
                $build = ToolkitBuild::create($request);

                yield new RunToolkitBuild($build->id, $build->version);
            }

            yield from $change->observation;

            $reconciled[] = $selection;
        }

        return $reconciled;
    }
}
