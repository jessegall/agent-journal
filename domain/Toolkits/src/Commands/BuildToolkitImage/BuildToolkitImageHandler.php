<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\BuildToolkitImage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Catalogue\ToolkitManifestReader;
use Domain\Toolkits\Commands\Concerns\StartsImageBuild;
use Domain\Toolkits\Jobs\RequestToolkitImageBuild;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Support\ToolkitChoiceReader;
use Generator;

#[Handles(BuildToolkitImageCommand::class)]
final readonly class BuildToolkitImageHandler extends CommandHandler
{
    use StartsImageBuild;

    public function __construct(private ToolkitManifestReader $manifests, private ToolkitChoiceReader $choices) {}

    /**
     * Builds the image's toolkits as they are now.
     *
     * @param  BuildToolkitImageCommand  $command
     * @param  ToolkitImage  $image
     * @return Generator<int, RequestToolkitImageBuild|RunToolkitBuild, mixed, ToolkitImage>
     */
    public function handle(BuildToolkitImageCommand $command, ToolkitImage $image): Generator
    {
        yield from $this->startBuildOf($image, $this->manifests, $this->choices);

        return $image;
    }
}
