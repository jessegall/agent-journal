<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\TestCustomTool;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Toolkits\Commands\CatalogueCommand;
use Domain\Toolkits\Data\CustomToolData;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Resources\ToolkitImageResource;

/**
 * Saves a tool of a few Dockerfile lines to the catalogue, as Save does, and builds the image's toolkits with it as a
 * test, which never becomes the build the image's agents start on.
 *
 * @extends CatalogueCommand<ToolkitImageResource>
 */
#[PageCommand]
#[Policy(ToolkitImage::class, Authorize::Update)]
final readonly class TestCustomToolCommand extends CatalogueCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(ToolkitImage::class)]
        public string $imageId,
        public CustomToolData $data,
    ) {}
}
