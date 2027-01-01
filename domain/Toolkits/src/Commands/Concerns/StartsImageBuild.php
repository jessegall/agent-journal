<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\Concerns;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Data\ImageBuildWaitData;
use Domain\Toolkits\Data\RetryToolkitBuildData;
use Domain\Toolkits\Jobs\RequestToolkitImageBuild;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitImage;
use Generator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Starts the build of an image, as its Build button does.
 */
trait StartsImageBuild
{
    /**
     * Freezes the image's toolkits and requests their build on the drivers of the records that picked it, or on every
     * driver while none did. A usable build of the same toolkits ends it at once, and one that failed runs again.
     *
     * @param  ToolkitImage  $image
     * @param  Option<string>  $requesterId
     * @return Generator<int, RequestToolkitImageBuild|RunToolkitBuild, mixed, void>
     */
    private function startBuildOf(ToolkitImage $image, Option $requesterId = new None()): Generator
    {
        $manifest = $this->manifests->manifestOf($image->toolkits);

        $image->startBuild($manifest);

        $earlier = ToolkitBuild::query()->forSelection($manifest->digest)->get();
        $usable = $earlier->first(static fn (ToolkitBuild $build): bool => $build->status->isUsable());
        $providers = $this->choices->driversOfImage($image->id);

        if ($usable instanceof ToolkitBuild) {
            $image->takeBuildOutcome($usable->status, $manifest->keys());
        }

        foreach ($earlier as $build) {
            if ($build->status->isProblem() && $build->retry(RetryToolkitBuildData::new())) {
                yield new RunToolkitBuild($build->id, $build->version);
            }
        }

        foreach ($requesterId as $actorId) {
            $pending = $this->pendingProviders($providers, $earlier);
            $wait = new ImageBuildWaitData($actorId, $manifest->digest, $pending);

            $image->awaitBuild($wait);
        }

        foreach ($providers as $providerKey) {
            yield new RequestToolkitImageBuild($manifest, $providerKey);
        }
    }

    /**
     * The providers whose current targets lack a usable build.
     *
     * @param  list<string>  $providers
     * @param  Collection<int, ToolkitBuild>  $earlier
     * @return list<string>
     */
    private function pendingProviders(array $providers, Collection $earlier): array
    {
        $ready = $earlier->filter(static fn (ToolkitBuild $build): bool => $build->status->isUsable());
        $digests = $ready->pluck('target_digest')->all();
        $pending = [];

        foreach ($providers as $provider) {
            $target = $this->targets->targetOf($provider);
            $isReady = $target->isDefined() && in_array($target->get()->digest(), $digests, true);

            if (! $isReady) {
                $pending[] = $provider;
            }
        }

        return $pending;
    }
}
