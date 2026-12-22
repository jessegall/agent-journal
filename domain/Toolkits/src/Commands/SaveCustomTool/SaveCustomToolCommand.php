<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\SaveCustomTool;

use App\Engine\Bus\Attributes\Target;
use Domain\Toolkits\Commands\CatalogueCommand;
use Domain\Toolkits\Data\CustomToolData;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Resources\ToolkitImageResource;

/**
 * Saves a tool of a few Dockerfile lines to the catalogue, as a toolkit of its own under Custom, and puts it in the
 * image, to build when Build is pressed.
 *
 * @extends CatalogueCommand<ToolkitImageResource>
 */
final readonly class SaveCustomToolCommand extends CatalogueCommand
{
    public function __construct(
        #[Target(ToolkitImage::class)]
        public string $imageId,
        public CustomToolData $data,
    ) {}
}
