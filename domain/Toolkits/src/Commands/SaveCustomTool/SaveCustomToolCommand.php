<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\SaveCustomTool;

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
 * Saves a tool of a few Dockerfile lines to the catalogue, as a toolkit of its own under Custom, and puts it in the
 * image, to build when Build is pressed.
 *
 * @extends CatalogueCommand<ToolkitImageResource>
 */
#[PageCommand]
#[Policy(ToolkitImage::class, Authorize::Update)]
final readonly class SaveCustomToolCommand extends CatalogueCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(ToolkitImage::class)]
        public string $imageId,
        public CustomToolData $data,
    ) {}
}
