<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\BuildToolkitImage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Catalogue\ToolkitManifestReader;
use Domain\Toolkits\Data\RetryToolkitBuildData;
use Domain\Toolkits\Jobs\RequestToolkitImageBuild;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Support\ToolkitChoiceReader;
use Generator;

#[Handles(BuildToolkitImageCommand::class)]
final readonly class BuildToolkitImageHandler extends CommandHandler
{
    public function __construct(private ToolkitManifestReader $manifests, private ToolkitChoiceReader $choices) {}

    /**
     * Freezes the image's toolkits and requests their build on the drivers of the records that picked it, or on every
     * driver while none did. A usable build of the same toolkits ends it at once, and one that failed runs again.
     *
     * @param  BuildToolkitImageCommand  $command
     * @param  ToolkitImage  $image
     * @return Generator<int, RequestToolkitImageBuild|RunToolkitBuild, mixed, ToolkitImage>
     */
    public function handle(BuildToolkitImageCommand $command, ToolkitImage $image): Generator
    {
        $manifest = $this->manifests->manifestOf($image->toolkits);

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

        foreach ($this->choices->driversOfImage($command->imageId) as $providerKey) {
            yield new RequestToolkitImageBuild($manifest->pins(), $providerKey);
        }

        return $image;
    }
}
