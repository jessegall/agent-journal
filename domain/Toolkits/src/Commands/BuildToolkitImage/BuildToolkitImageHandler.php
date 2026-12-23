<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\BuildToolkitImage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Catalog\ToolkitManifestReader;
use Domain\Toolkits\Jobs\RequestToolkitImageBuild;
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
     * driver while none did; a selection built before ends the build at once, a usable build of it first.
     *
     * @param  BuildToolkitImageCommand  $command
     * @param  ToolkitImage  $image
     * @return Generator<int, RequestToolkitImageBuild, mixed, ToolkitImage>
     */
    public function handle(BuildToolkitImageCommand $command, ToolkitImage $image): Generator
    {
        $manifest = $this->manifests->manifestOf($image->toolkits);

        $image->startBuild($manifest);

        $earlier = ToolkitBuild::query()->forSelection($manifest->digest)->get()->sortByDesc(
            static fn (ToolkitBuild $build): bool => $build->status->isUsable(),
        );

        foreach ($earlier->take(1) as $build) {
            $image->takeBuildOutcome($build->status, $manifest->keys());
        }

        foreach ($this->choices->driversOfImage($command->imageId) as $providerKey) {
            yield new RequestToolkitImageBuild($manifest->pins(), $providerKey);
        }

        return $image;
    }
}
