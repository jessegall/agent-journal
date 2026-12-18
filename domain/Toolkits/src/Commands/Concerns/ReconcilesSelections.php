<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\Concerns;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Toolkits\Data\BuildTargetData;
use Domain\Toolkits\Dto\ProfileTarget;
use Domain\Toolkits\Dto\TargetObservation;
use Domain\Toolkits\Images\BuildTargetResolver;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitSelection;
use Generator;

/**
 * Reconciles a profile's selection for a handler: the driver's target is read once and the build already there is read
 * in the handler's transaction, then the selection decides what follows.
 *
 * @property-read BuildTargetResolver $targets
 */
trait ReconcilesSelections
{
    /**
     * Reconciles the selection with the profile and its driver's target, creates the build it needs, and yields the
     * work that follows the commit.
     *
     * @param  ToolkitSelection  $selection
     * @param  Option<ProfileResource>  $profile  none when the profile is gone
     * @param  Option<TargetObservation>  $observation  an observation of the target that came with the reconcile
     * @return Generator<int, object, mixed, void>
     */
    private function reconcileSelection(
        ToolkitSelection $selection,
        Option $profile = new None(),
        Option $observation = new None(),
    ): Generator {
        $provider = $profile->map(self::providerKeyOf(...));
        $target = $provider->flatMap($this->targets->targetOf(?, $observation));
        $builtTarget = $target->filter(self::isBuilt($selection, ?));

        $profileTarget = ProfileTarget::from([
            'provider' => $provider,
            'target' => $target,
            'isBuilt' => $builtTarget->isDefined(),
        ]);

        $change = $selection->reconcileWith($profileTarget);

        foreach ($change->request as $request) {
            $build = ToolkitBuild::create($request);

            yield new RunToolkitBuild($build->id, $build->version);
        }

        yield from $change->observation;
    }

    /**
     * The key of the driver the profile runs on.
     */
    private static function providerKeyOf(ProfileResource $profile): string
    {
        return $profile->program->key();
    }

    /**
     * Whether the selection's applied choice has its build for the target already.
     */
    private static function isBuilt(ToolkitSelection $selection, BuildTargetData $target): bool
    {
        $targetDigest = $target->digest();

        return $selection->applied_digest->map(self::hasBuild(?, $targetDigest))->getOrElse(false);
    }

    /**
     * Whether the toolkits with the digest have a build for the target.
     */
    private static function hasBuild(string $selectionDigest, string $targetDigest): bool
    {
        return ToolkitBuild::query()->forSelection($selectionDigest)->forTarget($targetDigest)->exists();
    }
}
