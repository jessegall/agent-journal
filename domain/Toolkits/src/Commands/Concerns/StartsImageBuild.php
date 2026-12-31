<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\Concerns;

use Domain\Toolkits\Catalogue\ToolkitManifestReader;
use Domain\Toolkits\Data\RetryToolkitBuildData;
use Domain\Toolkits\Jobs\RequestToolkitImageBuild;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Support\ToolkitChoiceReader;
use Generator;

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
     * @param  ToolkitManifestReader  $manifests
     * @param  ToolkitChoiceReader  $choices
     * @return Generator<int, RequestToolkitImageBuild|RunToolkitBuild, mixed, void>
     */
    private function startBuildOf(
        ToolkitImage $image,
        ToolkitManifestReader $manifests,
        ToolkitChoiceReader $choices,
    ): Generator {
        $manifest = $manifests->manifestOf($image->toolkits);

        $image->startBuild($manifest);

        $earlier = ToolkitBuild::query()->forSelection($manifest->digest)->get();
        $usable = $earlier->first(static fn (ToolkitBuild $build): bool => $build->status->isUsable());

        if ($usable instanceof ToolkitBuild) {
            $image->takeBuildOutcome($usable->status, $manifest->keys());
        }

        foreach ($earlier as $build) {
            if ($build->status->isProblem() && $build->retry(RetryToolkitBuildData::new())) {
                yield new RunToolkitBuild($build->id, $build->version);
            }
        }

        foreach ($choices->driversOfImage($image->id) as $providerKey) {
            yield new RequestToolkitImageBuild($manifest, $providerKey);
        }
    }
}
