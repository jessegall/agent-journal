<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\TestCustomTool;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Catalogue\EntryReviewer;
use Domain\Toolkits\Catalogue\ToolkitDrafter;
use Domain\Toolkits\Catalogue\ToolkitManifestReader;
use Domain\Toolkits\Commands\Concerns\WritesCustomTool;
use Domain\Toolkits\Data\CustomToolData;
use Domain\Toolkits\Jobs\RequestToolkitImageBuild;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Support\ToolkitChoiceReader;
use Generator;

#[Handles(TestCustomToolCommand::class)]
final readonly class TestCustomToolHandler extends CommandHandler
{
    use WritesCustomTool;

    public function __construct(
        private ToolkitDrafter $drafter,
        private EntryReviewer $reviewer,
        private ToolkitManifestReader $manifests,
        private ToolkitChoiceReader $choices,
    ) {}

    /**
     * Saves the tool to the catalogue, freezes the image's toolkits with its toolkit and requests their build on the
     * drivers the image is built on, as the image's test.
     *
     * @param  TestCustomToolCommand  $command
     * @param  Actor  $actor
     * @param  ToolkitImage  $image
     * @param  CustomToolData  $data
     * @return Generator<int, RequestToolkitImageBuild, mixed, ToolkitImage>
     */
    public function handle(
        TestCustomToolCommand $command,
        Actor $actor,
        ToolkitImage $image,
        CustomToolData $data,
    ): Generator {
        $toolkit = $this->writeTool($actor, $data, $this->drafter, $this->reviewer);
        $manifest = $this->manifests->manifestOf($image->toolkitsWith($toolkit));

        $image->startTest($actor, $manifest, $toolkit);

        foreach ($this->choices->driversOfImage($command->imageId) as $providerKey) {
            yield new RequestToolkitImageBuild($manifest, $providerKey);
        }

        return $image;
    }
}
